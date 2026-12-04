<?php
// formatar.php: funções que só mudam a aparência de um dado na tela
// fazem parte do layout: trocar o layout pode trocar este arquivo junto

// "2026-12-08T14:00:00" vira "ter, 08/12"
function dataCurta($valor)
{
    $dias = ['dom', 'seg', 'ter', 'qua', 'qui', 'sex', 'sáb'];
    $tempo = strtotime($valor);
    return $dias[date('w', $tempo)] . ', ' . date('d/m', $tempo);
}

// "2026-12-08T14:00:00" vira "ter, 08/12/2026"
function dataCompleta($valor)
{
    return dataCurta($valor) . '/' . date('Y', strtotime($valor));
}

// início e fim viram "14:00–15:30"
function horario($inicio, $fim)
{
    return date('H:i', strtotime($inicio)) . '–' . date('H:i', strtotime($fim));
}

// "CONCLUIDA" vira "Concluída"
function nomeStatus($status)
{
    $nomes = [
        'ABERTA'    => 'Aberta',
        'CONCLUIDA' => 'Concluída',
        'CANCELADA' => 'Cancelada',
        'ATIVA'     => 'Ativa',
    ];
    return $nomes[$status] ?? $status;
}

// classe do CSS para a bolinha do status: "CONCLUIDA" vira "concluida"
function classeStatus($status)
{
    return strtolower($status);
}

// "MONITOR" vira "Monitor"
function nomePapel($papel)
{
    $nomes = ['ALUNO' => 'Aluno', 'MONITOR' => 'Monitor', 'COORDENADOR' => 'Coordenação', 'ADMIN' => 'Administração'];
    return $nomes[$papel] ?? $papel;
}

// 4.6 vira "4,6"
function decimal($numero)
{
    return number_format($numero, 1, ',', '');
}
