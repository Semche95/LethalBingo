<?php

$finder = new PhpCsFixer\Finder()
    ->in([
        __DIR__.'/src',
        __DIR__.'/tests',
    ])
;

return new PhpCsFixer\Config()
    ->setRules([
        '@Symfony' => true,
        '@PHP8x4Migration' => true,
        // Existing project style: spaces around the concatenation operator
        'concat_space' => ['spacing' => 'one'],
        // Existing project style: global classes imported via `use` rather than prefixed with `\`
        'global_namespace_import' => ['import_classes' => true, 'import_constants' => false, 'import_functions' => false],
        // Existing project style: non-yoda comparisons (`$value === null`)
        // Existing project style: parameter attributes on the same line (`#[LiveArg] int $index`)
        'method_argument_space' => ['after_heredoc' => true, 'on_multiline' => 'ignore', 'attribute_placement' => 'same_line'],
        'yoda_style' => ['equal' => false, 'identical' => false, 'less_and_greater' => false],
    ])
    ->setFinder($finder)
;
