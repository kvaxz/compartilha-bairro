<?php
class Indicadores
{
    public static function publicos(): array
    {
        return [
            'moradores' => (int)Banco::valor('SELECT COUNT(*) FROM usuarios WHERE ativo = 1'),
            'objetos' => (int)Banco::valor("SELECT COUNT(*) FROM objetos WHERE status IN ('disponivel','reservado')"),
            'concluidas' => (int)Banco::valor("SELECT COUNT(*) FROM solicitacoes WHERE status = 'concluida'"),
        ];
    }

    public static function admin(): array
    {
        $p = self::publicos();
        $p['denuncias'] = (int)Banco::valor("SELECT COUNT(*) FROM denuncias WHERE status = 'aberta'");
        $p['pendentes'] = (int)Banco::valor("SELECT COUNT(*) FROM solicitacoes WHERE status = 'pendente'");
        $p['andamento'] = (int)Banco::valor("SELECT COUNT(*) FROM solicitacoes WHERE status IN ('aceita','em_andamento')");
        $p['removidos'] = (int)Banco::valor("SELECT COUNT(*) FROM objetos WHERE status = 'removido'");
        foreach (['emprestimo', 'doacao', 'troca'] as $m) {
            $p['concluidas_' . $m] = (int)Banco::valor("SELECT COUNT(*) FROM solicitacoes WHERE status = 'concluida' AND modalidade = ?", [$m]);
        }
        return $p;
    }
}
