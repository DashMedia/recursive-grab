<?php
/* The tags to try and what each must give. "was" is what the last published version gave, where that differed. */
return array(
    'prepare' => function ($modx, $site) {
        $ids = array();
        $tvs = array('banner' => '', 'spare' => '', 'preset' => 'the default');
        foreach ($tvs as $name => $default) {
            $tv = $modx->newObject('modTemplateVar');
            $tv->fromArray(array('name' => $name, 'type' => 'text', 'default_text' => $default));
            $tv->save();
            $tvs[$name] = $tv;
            $ids['tv_' . $name] = $tv->get('id');
        }
        $page = function ($name, $parent, $values = array(), $content = '') use ($modx, $tvs, &$ids) {
            $resource = $modx->newObject('modResource');
            $resource->fromArray(array('pagetitle' => $name, 'alias' => $name, 'published' => 1, 'template' => 1, 'parent' => $parent, 'content' => $content, 'context_key' => 'web'));
            $resource->save();
            $ids[$name] = $resource->get('id');
            foreach ($values as $tv => $value) {
                $tvs[$tv]->setValue($ids[$name], $value);
                $tvs[$tv]->save();
            }
        };
        $page('top', 0, array('banner' => 'top banner'));
        $page('middle', $ids['top'], array('spare' => 'middle spare'));
        $page('leaf', $ids['middle'], array(), '<i>[[recursiveGrab? &tv=`banner`]]</i>');
        $page('own', $ids['middle'], array('banner' => 'own banner'));
        $page('nought', $ids['top'], array('banner' => '0'));
        $page('bare', 0);
        $page('backup', 0, array('banner' => 'backup banner', 'spare' => 'backup spare'));
        $page('orphan', 0);
        $page('itself', 0);
        $page('loop_a', 0, array(), "[[!littleMemory]]<i>[[!recursiveGrab? &tv=`banner` &fallbackId=`{$ids['backup']}`]]</i> <b>[[!recursiveGrab? &id=`{$ids['itself']}` &tv=`banner`]]</b>");
        $page('loop_b', $ids['loop_a']);
        $page('elsewhere', 0, array(), '[[!moveCore]]<i>[[!recursiveGrab? &tv=`banner`]]</i>');
        // MODX's manager won't save these, but imports and hand edits of the database have
        foreach (array('orphan' => 99999, 'loop_a' => $ids['loop_b'], 'itself' => $ids['itself']) as $name => $parent) {
            $modx->exec("UPDATE {$modx->getTableName('modResource')} SET parent = {$parent} WHERE id = {$ids[$name]}");
        }
        /* A copy of the class outside the core folder, for recursivegrab.core_path */
        mkdir($site . '/elsewhere/lib', 0755, true);
        file_put_contents($site . '/elsewhere/lib/RecursiveGrab.php', '<?php class RecursiveGrab { public function __construct($modx, $properties) {} public function get($tv) { return "elsewhere"; } }');
        $snippets = array(
            'moveCore' => '$modx->setOption("recursivegrab.core_path", MODX_BASE_PATH . "elsewhere/");',
            'littleMemory' => 'ini_set("memory_limit", "40M");', // 0.2.0 runs until memory is full, this keeps the wait short
        );
        foreach ($snippets as $name => $code) {
            $snippet = $modx->newObject('modSnippet');
            $snippet->fromArray(array('name' => $name, 'snippet' => $code));
            $snippet->save();
        }
        return $ids;
    },
    'cases' => function ($ids) {
        $grab = function ($page, $more = '', $tv = 'banner') use ($ids) {
            return "[[!recursiveGrab? &id=`{$ids[$page]}` &tv=`{$tv}`{$more}]]";
        };
        $backup = " &fallbackId=`{$ids['backup']}`";
        return array(
            'its own value' => array('tag' => $grab('own'), 'expect' => 'own banner'),
            "its parent's value" => array('tag' => $grab('leaf', '', 'spare'), 'expect' => 'middle spare'),
            "its grandparent's value" => array('tag' => $grab('leaf'), 'expect' => 'top banner'),
            'cached' => array('tag' => str_replace('!', '', $grab('leaf')), 'expect' => 'top banner'),
            'no id means this page' => array('tag' => '[[!recursiveGrab? &tv=`banner`]]', 'page' => $ids['leaf'], 'expect' => 'top banner'),
            'a TV by its ID' => array('tag' => $grab('leaf', '', $ids['tv_banner']), 'expect' => 'top banner'),
            'the default value of a TV counts' => array('tag' => $grab('leaf', '', 'preset'), 'expect' => 'the default'),
            'a value wins over the fallback' => array('tag' => $grab('leaf', $backup), 'expect' => 'top banner'),
            'the fallback' => array('tag' => $grab('bare', $backup), 'expect' => 'backup banner'),
            'the fallback, from another TV' => array('tag' => $grab('bare', $backup . ' &fallbackTv=`spare`'), 'expect' => 'backup spare'),
            'a fallback that is blank too' => array('tag' => $grab('bare', " &fallbackId=`{$ids['bare']}`"), 'expect' => ''),
            'the fallback does not look at its parents' => array('tag' => $grab('bare', " &fallbackId=`{$ids['leaf']}`"), 'expect' => ''),
            'no value and no fallback' => array('tag' => $grab('bare'), 'expect' => ''),
            'a fallback that does not exist' => array('tag' => $grab('bare', ' &fallbackId=`99999`'), 'expect' => ''),
            'a blank fallback' => array('tag' => $grab('bare', ' &fallbackId=``'), 'expect' => ''),
            'a fallback of zero' => array('tag' => $grab('bare', ' &fallbackId=`0`'), 'expect' => ''),
            'a fallback TV that does not exist' => array('tag' => $grab('bare', $backup . ' &fallbackTv=`nothing`'), 'expect' => ''),
            'an id that does not exist' => array('tag' => '[[!recursiveGrab? &id=`99999` &tv=`banner`]]', 'expect' => ''),
            'an id that does not exist, with a fallback' => array('tag' => "[[!recursiveGrab? &id=`99999` &tv=`banner`{$backup}]]", 'expect' => 'backup banner'),
            'a blank id' => array('tag' => '[[!recursiveGrab? &id=`` &tv=`banner`]]', 'page' => $ids['leaf'], 'expect' => ''),
            'an id of zero' => array('tag' => '[[!recursiveGrab? &id=`0` &tv=`banner`]]', 'page' => $ids['leaf'], 'expect' => ''),
            'a TV that does not exist' => array('tag' => $grab('leaf', '', 'nothing'), 'expect' => ''),
            'no TV given' => array('tag' => "[[!recursiveGrab? &id=`{$ids['leaf']}`]]", 'expect' => ''),
            'a parent that does not exist' => array('tag' => $grab('orphan'), 'expect' => ''),
            'a zero counts as no value' => array('tag' => $grab('nought'), 'expect' => ''),
            'a zero gives way to the fallback' => array('tag' => $grab('nought', $backup), 'expect' => 'backup banner'),
            'twice in one page' => array('tag' => $grab('own') . ', ' . $grab('leaf'), 'expect' => 'own banner, top banner'),
        );
    },
    'pages' => function ($ids) {
        return array(
            'page in the tree' => array('id' => $ids['leaf'], 'has' => array('<i>top banner</i>')),
            'recursivegrab.core_path is respected' => array('id' => $ids['elsewhere'], 'has' => array('<i>elsewhere</i>')),
            'page in a loop of parents' => array('id' => $ids['loop_a'], 'has' => array('<i>backup banner</i> <b></b>'), 'was' => array('status' => 500, 'has' => array())),
        );
    },
);
