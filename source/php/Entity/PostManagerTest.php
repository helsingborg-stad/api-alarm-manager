<?php

namespace ApiAlarmManager\Entity;

use ApiAlarmManager\Alarm;
use ApiAlarmManager\Station;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Namespaced overrides of the WordPress functions used by PostManager::save().
 * Unqualified calls inside this namespace resolve to these before the globals.
 */
function wp_insert_post($post)
{
    PostManagerTest::$inserted[] = $post;
    return 123;
}

function get_posts($args)
{
    return [];
}

class PostManagerTest extends TestCase
{
    public static array $inserted = [];

    protected function setUp(): void
    {
        self::$inserted = [];
    }

    #[TestDox("save() includes properties declared on the subclass")]
    public function testSaveIncludesDeclaredSubclassProperties()
    {
        $alarm                     = new Alarm();
        $alarm->post_title         = 'Brand i byggnad';
        $alarm->_alarm_manager_uid = 'uid-1';
        $alarm->case_id            = 'case-1';

        $alarm->save();

        $post = self::$inserted[0];
        $this->assertSame('Brand i byggnad', $post['post_title']);
        $this->assertSame('alarm', $post['post_type']);
        $this->assertSame('uid-1', $post['meta_input']['_alarm_manager_uid']);
        $this->assertSame('case-1', $post['meta_input']['case_id']);
    }

    #[TestDox("save() does not save base class config as post meta")]
    public function testSaveExcludesBaseClassProperties()
    {
        $station             = new Station();
        $station->post_title = 'Helsingborg 1';

        $station->save();

        $meta = self::$inserted[0]['meta_input'];
        $this->assertArrayNotHasKey('post_type', $meta);
        $this->assertArrayNotHasKey('post_status', $meta);
        $this->assertArrayNotHasKey('allowedPostFields', $meta);
        $this->assertSame('Helsingborg 1', self::$inserted[0]['post_title']);
    }
}
