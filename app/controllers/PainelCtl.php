<?php
class PainelCtl extends Ctl
{
    public function inicio(): void
    {
        $uid = (int)Sessao::id();
        Solicitacoes::avisarAtrasos($uid);
        $todas = Solicitacoes::doUsuario($uid);
        $eu = fn($s) => (int)$s['solicitante_id'] === $uid;
        $dono = fn($s) => (int)$s['proprietario_id'] === $uid;
        $f = fn(callable $fn) => array_values(array_filter($todas, $fn));
        $meus = Objetos::doUsuario($uid, false);
        $d = [
            'titulo' => 'Meu painel',
            'meus' => $meus,
            'recebidas' => $f(fn($s) => $dono($s) && $s['status'] === 'pendente'),
            'enviadas' => $f(fn($s) => $eu($s) && in_array($s['status'], ['pendente', 'aceita', 'em_andamento'], true)),
            'emprestimos' => $f(fn($s) => $eu($s) && $s['modalidade'] === 'emprestimo' && $s['status'] === 'em_andamento'),
            'devolucoes' => $f(fn($s) => $dono($s) && $s['modalidade'] === 'emprestimo' && $s['status'] === 'em_andamento'),
            'andamento' => $f(fn($s) => $s['modalidade'] !== 'emprestimo' && in_array($s['status'], ['aceita', 'em_andamento'], true)),
            'historico' => $f(fn($s) => in_array($s['status'], ['concluida', 'recusada', 'cancelada'], true)),
            'notificacoes' => Notificacoes::recentes($uid),
        ];
        $d['anunciosAtivos'] = count(array_filter($meus, fn($o) => in_array($o['status'], ['disponivel', 'reservado'], true)));
        Visao::render('painel', $d);
    }

    public function lerNotificacoes(): void
    {
        Notificacoes::marcarLidas((int)Sessao::id());
        redirecionar('/painel#notificacoes');
    }
}
