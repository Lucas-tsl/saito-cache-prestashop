<?php
/**
 * Traduction anglaise du module (translations/en.php), sans PrestaShop :
 *   php tests/test-translations.php
 *
 * Relève les textes passés à l() et à {l s=''}, recalcule la clé que
 * PrestaShop utilise pour chacun et vérifie qu'aucune ne manque ni n'est
 * inutile. Pour un nouveau texte, la ligne à ajouter est affichée.
 */
$name = 'saitocache';
$root = dirname(__DIR__);

/**
 * Textes des appels l('…') d'un fichier PHP : [[texte, fichier d'origine], …].
 */
function php_strings($file)
{
    $tokens = [];
    foreach (token_get_all(file_get_contents($file)) as $token) {
        if (!is_array($token) || !in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
            $tokens[] = is_array($token) ? $token : [0, $token];
        }
    }
    $strings = [];
    foreach ($tokens as $i => $token) {
        if ([T_STRING, 'l'] !== [$token[0], $token[1]] || T_OBJECT_OPERATOR !== $tokens[$i - 1][0]
            || '(' !== $tokens[$i + 1][1] || T_CONSTANT_ENCAPSED_STRING !== $tokens[$i + 2][0]) {
            continue;
        }
        // 'texte' ou 'début ' . 'suite' : les morceaux sont réunis.
        $text = '';
        for ($j = $i + 2; T_CONSTANT_ENCAPSED_STRING === $tokens[$j][0]; $j += 2) {
            $text .= literal($tokens[$j][1]);
            if ('.' !== $tokens[$j + 1][1]) {
                break;
            }
        }
        $source = ',' === $tokens[$j + 1][1] && T_CONSTANT_ENCAPSED_STRING === $tokens[$j + 2][0] ? literal($tokens[$j + 2][1]) : '';
        $strings[] = [$text, $source];
    }

    return $strings;
}

function literal($code)
{
    return stripslashes(substr($code, 1, -1));
}

/**
 * Clé de Translate::getModuleTranslation().
 */
function translation_key($name, $source, $text)
{
    return strtolower('<{' . $name . '}prestashop>' . $source) . '_' . md5(preg_replace("/\\\*'/", "\'", $text));
}

$expected = [];
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($files as $file) {
    $path = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
    if (preg_match('~^(\.git|tests|translations|saitohub|build|dist|docs|bin|scripts)/~', $path)) {
        continue;
    }
    if ('php' === $file->getExtension()) {
        foreach (php_strings($file->getPathname()) as $string) {
            $expected[translation_key($name, '' !== $string[1] ? $string[1] : $name, $string[0])] = $string[0];
        }
    } elseif ('tpl' === $file->getExtension()) {
        preg_match_all('~\{l\s+s=(\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\]|\\\\.)*")~u', file_get_contents($file->getPathname()), $matches);
        foreach ($matches[1] as $code) {
            $expected[translation_key($name, $file->getBasename('.tpl'), literal($code))] = literal($code);
        }
    }
}

$_MODULE = [];
require $root . '/translations/gb.php';
$british = $_MODULE;
$_MODULE = [];
require $root . '/translations/en.php';

$errors = [];
foreach (array_diff_key($expected, $_MODULE) as $key => $text) {
    $errors[] = "à traduire : \$_MODULE['" . $key . "'] = '…'; // " . $text;
}
foreach (array_diff_key($_MODULE, $expected) as $key => $text) {
    $errors[] = 'traduction inutile (texte français modifié ou retiré) : ' . $key . ' => ' . $text;
}
foreach (array_intersect_key($_MODULE, $expected) as $key => $text) {
    $variables = [];
    foreach ([$expected[$key], $text] as $version) {
        preg_match_all('/%(?:\d+\$)?[sd]/', $version, $matches);
        sort($matches[0]);
        $variables[] = $matches[0];
    }
    if ('' === $text || $variables[0] !== $variables[1]) {
        $errors[] = 'traduction vide ou variables différentes : ' . $expected[$key] . ' => ' . $text;
    }
    // l() échappe déjà le texte, et certains gabarits l'échappent encore.
    if (false !== strpbrk($text, '"&')) {
        $errors[] = 'utiliser “ ” et « and » plutôt que " et & : ' . $text;
    }
}
if (!$expected || $british !== $_MODULE) {
    $errors[] = 'aucun texte relevé, ou gb.php différent de en.php';
}

echo $errors ? implode("\n", $errors) . "\n" : 'OK : ' . count($_MODULE) . " textes traduits en anglais.\n";
exit($errors ? 1 : 0);
