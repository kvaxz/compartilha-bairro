<?php
class Objetos
{
    private const VISIVEIS = "('disponivel','reservado','indisponivel')";
    private const BASE = 'SELECT o.*, c.nome AS categoria, c.icone, u.nome AS dono_nome FROM objetos o JOIN categorias c ON c.id = o.categoria_id JOIN usuarios u ON u.id = o.usuario_id';

    public static function buscar(array $f, int $pagina, int $porPagina): array
    {
        $where = ['o.status IN ' . self::VISIVEIS, 'u.ativo = 1'];
        $p = [];
        if ($f['q'] !== '') {
            $like = '%' . addcslashes($f['q'], '%_\\') . '%';
            $where[] = '(o.titulo LIKE ? OR o.descricao LIKE ?)';
            array_push($p, $like, $like);
        }
        if ($f['categoria'] > 0) {
            $where[] = 'o.categoria_id = ?';
            $p[] = $f['categoria'];
        }
        if (isset(ROTULOS['modalidade'][$f['modalidade']])) {
            $where[] = 'o.modalidade = ?';
            $p[] = $f['modalidade'];
        }
        if ($f['bairro'] !== '') {
            $where[] = 'o.bairro LIKE ?';
            $p[] = '%' . addcslashes($f['bairro'], '%_\\') . '%';
        }
        if ($f['disponivel']) {
            $where[] = "o.status = 'disponivel'";
        }
        $cond = ' WHERE ' . implode(' AND ', $where);
        $total = (int)Banco::valor('SELECT COUNT(*) FROM objetos o JOIN usuarios u ON u.id = o.usuario_id' . $cond, $p);
        $offset = max(0, ($pagina - 1) * $porPagina);
        $itens = Banco::todos(self::BASE . $cond . ' ORDER BY o.criado_em DESC, o.id DESC LIMIT ' . (int)$porPagina . ' OFFSET ' . (int)$offset, $p);
        return [$itens, $total];
    }

    public static function recentes(int $n): array
    {
        return self::buscar(['q' => '', 'categoria' => 0, 'modalidade' => '', 'bairro' => '', 'disponivel' => true], 1, $n)[0];
    }

    public static function achar(int $id): ?array
    {
        return Banco::um(self::BASE . ' WHERE o.id = ?', [$id]);
    }

    public static function doUsuario(int $uid, bool $publico): array
    {
        $filtro = $publico ? 'o.status IN ' . self::VISIVEIS : "o.status <> 'removido'";
        return Banco::todos(self::BASE . " WHERE o.usuario_id = ? AND $filtro ORDER BY o.criado_em DESC, o.id DESC LIMIT 100", [$uid]);
    }

    public static function outrosDoDono(int $uid, int $exceto): array
    {
        return Banco::todos(self::BASE . ' WHERE o.usuario_id = ? AND o.id <> ? AND o.status IN (\'disponivel\',\'reservado\') ORDER BY o.criado_em DESC LIMIT 4', [$uid, $exceto]);
    }

    public static function criar(int $uid, array $d, ?string $foto): int
    {
        return Banco::inserir(
            'INSERT INTO objetos (usuario_id, categoria_id, titulo, descricao, conservacao, modalidade, bairro, foto) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$uid, $d['categoria'], $d['titulo'], $d['descricao'], $d['conservacao'], $d['modalidade'], $d['bairro'], $foto]
        );
    }

    public static function atualizar(int $id, array $d, ?string $foto): void
    {
        Banco::exec(
            'UPDATE objetos SET categoria_id = ?, titulo = ?, descricao = ?, conservacao = ?, modalidade = ?, bairro = ?, foto = COALESCE(?, foto) WHERE id = ?',
            [$d['categoria'], $d['titulo'], $d['descricao'], $d['conservacao'], $d['modalidade'], $d['bairro'], $foto, $id]
        );
    }

    public static function temReservaAtiva(int $id): bool
    {
        return (bool)Banco::valor("SELECT 1 FROM solicitacoes WHERE objeto_id = ? AND status IN ('aceita','em_andamento') LIMIT 1", [$id]);
    }

    public static function temHistorico(int $id): bool
    {
        return (bool)Banco::valor('SELECT 1 FROM solicitacoes WHERE objeto_id = ? LIMIT 1', [$id]);
    }

    public static function mudarStatus(int $id, int $uid, string $acao): array
    {
        return Banco::transacao(function () use ($id, $uid, $acao) {
            $o = Banco::um('SELECT * FROM objetos WHERE id = ? FOR UPDATE', [$id]);
            if (!$o || (int)$o['usuario_id'] !== $uid || $o['status'] === 'removido') {
                return [false, 'Anúncio não encontrado.'];
            }
            if (self::temReservaAtiva($id) || $o['status'] === 'reservado') {
                return [false, 'Este objeto possui uma transação em andamento. Conclua ou cancele antes de alterar o anúncio.'];
            }
            $novo = ['pausar' => 'pausado', 'ativar' => 'disponivel', 'indisponivel' => 'indisponivel', 'arquivar' => 'arquivado'][$acao] ?? null;
            if ($acao === 'excluir') {
                if (self::temHistorico($id)) {
                    $novo = 'arquivado';
                } else {
                    Banco::exec('DELETE FROM denuncias WHERE objeto_id = ?', [$id]);
                    Banco::exec('DELETE FROM objetos WHERE id = ?', [$id]);
                    Upload::apagar($o['foto']);
                    return [true, 'Anúncio excluído.'];
                }
            }
            if ($novo === null) {
                return [false, 'Ação inválida.'];
            }
            if ($acao === 'ativar' && !in_array($o['status'], ['pausado', 'indisponivel'], true)) {
                return [false, 'Este anúncio não pode ser reativado.'];
            }
            Banco::exec("UPDATE objetos SET status = ? WHERE id = ?", [$novo, $id]);
            if ($novo !== 'disponivel') {
                $pend = Banco::todos("SELECT id, solicitante_id FROM solicitacoes WHERE objeto_id = ? AND status = 'pendente'", [$id]);
                foreach ($pend as $s) {
                    Banco::exec("UPDATE solicitacoes SET status = 'recusada' WHERE id = ?", [$s['id']]);
                    Notificacoes::criar((int)$s['solicitante_id'], 'Sua solicitação por "' . $o['titulo'] . '" foi encerrada porque o anúncio saiu do ar.', '/solicitacoes/' . $s['id']);
                }
            }
            return [true, 'Anúncio atualizado: ' . rot('obj', $novo) . '.'];
        });
    }

    public static function moderar(int $id): bool
    {
        return Banco::transacao(function () use ($id) {
            $o = Banco::um('SELECT * FROM objetos WHERE id = ? FOR UPDATE', [$id]);
            if (!$o) {
                return false;
            }
            Banco::exec("UPDATE objetos SET status = 'removido' WHERE id = ?", [$id]);
            $ativas = Banco::todos("SELECT id, solicitante_id FROM solicitacoes WHERE objeto_id = ? AND status IN ('pendente','aceita')", [$id]);
            foreach ($ativas as $s) {
                Banco::exec("UPDATE solicitacoes SET status = 'cancelada' WHERE id = ?", [$s['id']]);
                Notificacoes::criar((int)$s['solicitante_id'], 'Uma solicitação foi cancelada porque o anúncio foi removido pela moderação.', '/solicitacoes/' . $s['id']);
            }
            Notificacoes::criar((int)$o['usuario_id'], 'Seu anúncio "' . $o['titulo'] . '" foi desativado pela moderação.', null);
            return true;
        });
    }

    public static function recentesAdmin(int $n): array
    {
        return Banco::todos(self::BASE . ' ORDER BY o.id DESC LIMIT ' . $n);
    }

    public static function admin(string $q, int $n): array
    {
        if ($q === '') {
            return self::recentesAdmin($n);
        }
        $like = '%' . addcslashes($q, '%_\\') . '%';
        return Banco::todos(self::BASE . ' WHERE o.titulo LIKE ? OR u.nome LIKE ? OR o.bairro LIKE ? ORDER BY o.id DESC LIMIT ' . $n, [$like, $like, $like]);
    }

    public static function adminStatus(int $id, string $status): array
    {
        if (!isset(ROTULOS['obj'][$status]) || $status === 'reservado') {
            return [false, 'Status inválido.'];
        }
        if ($status === 'removido') {
            return [self::moderar($id), 'Anúncio removido.'];
        }
        return Banco::transacao(function () use ($id, $status) {
            $o = Banco::um('SELECT * FROM objetos WHERE id = ? FOR UPDATE', [$id]);
            if (!$o) {
                return [false, 'Anúncio não encontrado.'];
            }
            if (self::temReservaAtiva($id)) {
                return [false, 'O objeto tem uma transação ativa. Peça que ela seja concluída ou cancelada.'];
            }
            Banco::exec('UPDATE objetos SET status = ? WHERE id = ?', [$status, $id]);
            return [true, 'Status atualizado.'];
        });
    }

    public static function excluirAdmin(int $id): array
    {
        return Banco::transacao(function () use ($id) {
            $o = Banco::um('SELECT * FROM objetos WHERE id = ? FOR UPDATE', [$id]);
            if (!$o) {
                return [false, 'Anúncio não encontrado.'];
            }
            if (self::temHistorico($id)) {
                return [false, 'O anúncio tem histórico de solicitações e não pode ser excluído. Use o status "Removido".'];
            }
            Banco::exec('DELETE FROM denuncias WHERE objeto_id = ?', [$id]);
            Banco::exec('DELETE FROM objetos WHERE id = ?', [$id]);
            Upload::apagar($o['foto']);
            return [true, 'Anúncio excluído.'];
        });
    }
}
