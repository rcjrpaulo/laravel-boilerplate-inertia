<?php

/*
 * Confere a cobertura do relatório Clover gerado pelo PHPUnit e falha se linhas,
 * métodos ou classes ficarem abaixo do mínimo.
 *
 * Uso: php tests/coverage-check.php <clover.xml> <mínimo em %>
 */

[$file, $minimum] = [$argv[1] ?? 'storage/coverage/clover.xml', (float) ($argv[2] ?? 99)];

if (! is_file($file)) {
    fwrite(STDERR, "Relatório de cobertura não encontrado: {$file}\n");
    exit(1);
}

$xml = simplexml_load_file($file);

$lines = ['covered' => 0, 'total' => 0];
$methods = ['covered' => 0, 'total' => 0];
$classes = ['covered' => 0, 'total' => 0];
$missing = [];

foreach ($xml->xpath('//file') as $fileNode) {
    $name = str_replace(getcwd().'/', '', (string) $fileNode['name']);
    $uncovered = [];

    foreach ($fileNode->line as $line) {
        if ((string) $line['type'] === 'method') {
            $methods['total']++;
            $methods['covered'] += (int) $line['count'] > 0 ? 1 : 0;
        } else {
            $lines['total']++;
            if ((int) $line['count'] > 0) {
                $lines['covered']++;
            } else {
                $uncovered[] = (int) $line['num'];
            }
        }
    }

    foreach ($fileNode->class as $class) {
        $metrics = $class->metrics;
        $classes['total']++;
        $classes['covered'] += ((int) $metrics['coveredmethods'] === (int) $metrics['methods']
            && (int) $metrics['coveredstatements'] === (int) $metrics['statements']) ? 1 : 0;
    }

    if ($uncovered !== []) {
        $missing[] = "  {$name}: linhas ".implode(', ', $uncovered);
    }
}

$failed = false;

foreach (['Linhas' => $lines, 'Métodos' => $methods, 'Classes' => $classes] as $label => $metric) {
    $percent = $metric['total'] === 0 ? 100.0 : $metric['covered'] / $metric['total'] * 100;
    $ok = $percent >= $minimum;
    $failed = $failed || ! $ok;

    printf("%-8s %6.2f%% (%d/%d) %s\n", $label, $percent, $metric['covered'], $metric['total'], $ok ? 'ok' : "ABAIXO DE {$minimum}%");
}

if ($missing !== []) {
    echo "Sem cobertura:\n".implode("\n", $missing)."\n";
}

exit($failed ? 1 : 0);
