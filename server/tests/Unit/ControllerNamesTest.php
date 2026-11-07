<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Code that is moved from a controller to another (or to a trait) keeps working only if the classes it names are imported there.
 * A test of a route does not reach every line, so this reads the files: every class used with :: or new must be imported, be in the same
 * namespace, or be a class of PHP.
 */
class ControllerNamesTest extends TestCase
{
    public function test_every_class_a_controller_or_a_trait_names_can_be_found()
    {
        $base = dirname(__DIR__, 2);
        $files = array_merge(glob($base.'/app/Http/Controllers/*.php'), glob($base.'/app/Http/Controllers/Concerns/*.php'));
        $this->assertGreaterThan(15, count($files));

        $problems = [];
        foreach ($files as $file) {
          $source = file_get_contents($file);
          preg_match('/^namespace ([^;]+);/m', $source, $ns);
          $namespace = $ns[1];
          preg_match_all('/^use ([A-Za-z0-9_\\\\]+)(?: as ([A-Za-z0-9_]+))?;/m', $source, $m, PREG_SET_ORDER);
          $imports = [];
          foreach ($m as $u) {
            $short = $u[2] ?? substr(strrchr('\\'.$u[1], '\\'), 1);
            $imports[strtolower($short)] = $u[1];
          }

          $tokens = token_get_all($source);
          $count = count($tokens);
          for ($i = 0; $i < $count; $i++) {
            $t = $tokens[$i];
            if (!is_array($t) || !in_array($t[0], [T_STRING, T_NAME_QUALIFIED, T_NAME_FULLY_QUALIFIED])) {
              continue;
            }
            $k = $i + 1;
            while (is_array($tokens[$k] ?? null) && $tokens[$k][0] === T_WHITESPACE) {
              $k++;
            }
            $p = $i - 1;
            while ($p >= 0 && is_array($tokens[$p]) && $tokens[$p][0] === T_WHITESPACE) {
              $p--;
            }
            $isStatic = is_array($tokens[$k] ?? null) && $tokens[$k][0] === T_DOUBLE_COLON;
            $isNew = $p >= 0 && is_array($tokens[$p]) && $tokens[$p][0] === T_NEW;
            // catch (Name $e) and  $x instanceof Name  name a class too
            $isInstanceof = $p >= 0 && is_array($tokens[$p]) && $tokens[$p][0] === T_INSTANCEOF;
            $isCatch = $p >= 0 && $tokens[$p] === '(' && ($q = $p - 1) >= 0;
            if ($isCatch) {
              while ($q >= 0 && is_array($tokens[$q]) && $tokens[$q][0] === T_WHITESPACE) {
                $q--;
              }
              $isCatch = $q >= 0 && is_array($tokens[$q]) && $tokens[$q][0] === T_CATCH;
            }
            if (!$isStatic && !$isNew && !$isInstanceof && !$isCatch) {
              continue;
            }
            $name = $t[1];
            $lower = strtolower($name);
            if (in_array($lower, ['self', 'static', 'parent'])) {
              continue;
            }
            if ($name[0] === '\\') {
              $found = class_exists($name) || interface_exists($name);
            } else {
              $first = strtolower(explode('\\', $name)[0]);
              // a name without a backslash is looked for in the namespace of the file, never among the global classes (Exception, Validator, Log...)
              $found = isset($imports[$first]) || class_exists($namespace.'\\'.$name);
            }
            if (!$found) {
              $problems[$file.':'.$t[2].' '.$name] = true;
            }
          }
        }

        $this->assertSame([], array_keys($problems), 'classes used and not imported');
    }
}
