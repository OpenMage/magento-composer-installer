<?php declare(strict_types = 1);

$ignoreErrors = [];
$ignoreErrors[] = [
	'rawMessage' => 'Parameter #2 $array of function implode expects array<string>, array<int, list<string>> given.',
	'identifier' => 'argument.type',
	'count' => 1,
	'path' => __DIR__ . '/src/MagentoHackathon/Composer/Helper.php',
];

return ['parameters' => ['ignoreErrors' => $ignoreErrors]];
