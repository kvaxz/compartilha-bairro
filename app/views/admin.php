<div class="conteudo">
    <h1>Administração</h1>
    <div class="numeros secao">
        <div class="numero"><strong><?= (int)$ind['moradores'] ?></strong>usuários ativos</div>
        <div class="numero"><strong><?= (int)$ind['objetos'] ?></strong>anúncios ativos</div>
        <div class="numero"><strong><?= (int)$ind['pendentes'] ?></strong>solicitações pendentes</div>
        <div class="numero"><strong><?= (int)$ind['andamento'] ?></strong>transações em andamento</div>
        <div class="numero"><strong><?= (int)$ind['concluidas'] ?></strong>concluídas (<?= (int)$ind['concluidas_emprestimo'] ?> empr., <?= (int)$ind['concluidas_doacao'] ?> doações, <?= (int)$ind['concluidas_troca'] ?> trocas)</div>
        <div class="numero"><strong><?= (int)$ind['denuncias'] ?></strong>denúncias abertas</div>
        <div class="numero"><strong><?= (int)$ind['removidos'] ?></strong>anúncios removidos</div>
    </div>

    <section class="secao"><h2>Denúncias abertas</h2>
        <?php if (!$denuncias): ?><p class="sub">Nenhuma denúncia aberta.</p><?php endif; ?>
        <?php foreach ($denuncias as $d): ?>
            <div class="item">
                <div>
                    <span class="selo erro-s"><?= e(rot('denuncia', $d['tipo'])) ?></span> <span class="pequeno sub"><?= e(data_br($d['criado_em'], true)) ?> · por <?= e($d['denunciante_nome']) ?></span>
                    <div><?= $d['objeto_id'] ? 'Anúncio: <a href="' . e(url('/anuncios/' . $d['objeto_id'])) . '">' . e($d['objeto_titulo']) . '</a> (' . e(rot('obj', $d['objeto_status'])) . ')' : '' ?><?= $d['usuario_id'] ? 'Usuário: <a href="' . e(url('/perfil/' . $d['usuario_id'])) . '">' . e($d['usuario_nome']) . '</a>' : '' ?></div>
                    <div><?= nl2br(e($d['descricao'])) ?></div>
                </div>
                <div class="acoes">
                    <?php foreach (array_filter(['analisada' => 'Marcar analisada', 'arquivada' => 'Arquivar', 'remover_anuncio' => $d['objeto_id'] ? 'Desativar anúncio' : null, 'desativar_usuario' => $d['usuario_id'] ? 'Desativar usuário' : null]) as $k => $r): ?>
                        <form method="post" action="<?= e(url('/admin/denuncias/' . $d['id'])) ?>" <?= in_array($k, ['remover_anuncio', 'desativar_usuario'], true) ? 'data-confirmar="Confirmar esta ação de moderação?"' : '' ?>><?= csrf_campo() ?><input type="hidden" name="acao" value="<?= e($k) ?>"><button class="btn peq <?= in_array($k, ['remover_anuncio', 'desativar_usuario'], true) ? 'perigo' : 'sec' ?>" type="submit"><?= e($r) ?></button></form>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </section>

    <form class="busca-admin" method="get" action="<?= e(url('/admin')) ?>" role="search">
        <label class="sr" for="q-admin">Buscar anúncios e usuários</label>
        <input id="q-admin" type="search" name="q" value="<?= e($q) ?>" maxlength="80" placeholder="Buscar por título, nome, e-mail ou bairro">
        <button class="btn" type="submit"><?= icone('busca') ?> Buscar</button>
    </form>

    <section class="secao" id="anuncios"><h2>Anúncios</h2>
        <div class="tabela-wrap"><table><thead><tr><th>Título</th><th>Proprietário</th><th>Modalidade</th><th>Status</th><th>Ações</th></tr></thead><tbody>
        <?php foreach ($objetos as $o): ?>
            <tr><td><a href="<?= e(url('/anuncios/' . $o['id'])) ?>"><?= e($o['titulo']) ?></a></td><td><?= e($o['dono_nome']) ?></td><td><?= e(rot('modalidade', $o['modalidade'])) ?></td><td><?= e(rot('obj', $o['status'])) ?></td>
                <td><div class="form-linha">
                <a class="btn sec peq" href="<?= e(url('/admin/anuncios/' . $o['id'] . '/editar')) ?>">Editar</a>
                <form class="form-linha" method="post" action="<?= e(url('/admin/anuncios/' . $o['id'] . '/status')) ?>"><?= csrf_campo() ?>
                    <label class="sr" for="st<?= (int)$o['id'] ?>">Status</label>
                    <select id="st<?= (int)$o['id'] ?>" name="status"><?php foreach (['disponivel', 'pausado', 'indisponivel', 'arquivado', 'removido'] as $k): ?><option value="<?= e($k) ?>" <?= $o['status'] === $k ? 'selected' : '' ?>><?= e(rot('obj', $k)) ?></option><?php endforeach; ?></select>
                    <button class="btn sec peq" type="submit">Aplicar</button>
                </form>
                <form method="post" action="<?= e(url('/admin/anuncios/' . $o['id'] . '/excluir')) ?>" data-confirmar="Excluir definitivamente este anúncio? Só é possível se ele não tiver histórico de solicitações."><?= csrf_campo() ?><button class="btn perigo peq" type="submit">Excluir</button></form>
            </div></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    </section>

    <section class="secao" id="usuarios"><h2>Usuários</h2>
        <div class="tabela-wrap"><table><thead><tr><th>Nome</th><th>E-mail</th><th>Bairro</th><th>Papel</th><th>CPF</th><th>Situação</th><th>Ações</th></tr></thead><tbody>
        <?php foreach ($usuarios as $x): ?>
            <tr><td><a href="<?= e(url('/perfil/' . $x['id'])) ?>"><?= e($x['nome']) ?></a></td><td><?= e($x['email']) ?></td><td><?= e($x['bairro']) ?></td><td><?= e($x['papel']) ?></td><td><?= $x['cpf_final'] ? 'Informado (final ' . e($x['cpf_final']) . ')' : 'Não informado' ?></td><td><?= $x['ativo'] ? 'Ativo' : 'Desativado' ?></td>
                <td><div class="form-linha"><a class="btn sec peq" href="<?= e(url('/admin/usuarios/' . $x['id'] . '/editar')) ?>">Editar</a><?php if ($x['papel'] !== 'admin'): ?><form method="post" action="<?= e(url('/admin/usuarios/' . $x['id'] . '/ativo')) ?>"><?= csrf_campo() ?><input type="hidden" name="valor" value="<?= $x['ativo'] ? '0' : '1' ?>"><button class="btn sec peq" type="submit"><?= $x['ativo'] ? 'Desativar' : 'Reativar' ?></button></form><?php endif; ?></div></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
    </section>

    <section class="secao" id="categorias"><h2>Categorias</h2>
        <div class="tabela-wrap"><table><thead><tr><th>Categoria</th><th>Anúncios ativos</th></tr></thead><tbody>
        <?php foreach ($categorias as $c): ?><tr><td><form class="form-linha" method="post" action="<?= e(url('/admin/categorias/' . $c['id'])) ?>"><?= csrf_campo() ?><label class="sr" for="cat<?= (int)$c['id'] ?>">Nome da categoria</label><input id="cat<?= (int)$c['id'] ?>" type="text" name="nome" value="<?= e($c['nome']) ?>" maxlength="60" required><button class="btn sec peq" type="submit">Renomear</button></form></td><td><?= (int)$c['total'] ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
        <form class="form-linha" style="margin-top:1rem" method="post" action="<?= e(url('/admin/categorias')) ?>"><?= csrf_campo() ?>
            <label class="sr" for="cat-nova">Nova categoria</label><input id="cat-nova" type="text" name="nome" placeholder="Nova categoria" maxlength="60" required>
            <label class="sr" for="cat-icone">Ícone</label><select id="cat-icone" name="icone"><?php foreach (['caixa' => 'Caixa', 'ferramenta' => 'Ferramenta', 'livro' => 'Livro', 'jogo' => 'Jogo', 'casa' => 'Casa', 'folha' => 'Folha', 'barraca' => 'Lazer'] as $k => $r): ?><option value="<?= e($k) ?>"><?= e($r) ?></option><?php endforeach; ?></select>
            <button class="btn peq" type="submit">Adicionar</button>
        </form>
    </section>
</div>
