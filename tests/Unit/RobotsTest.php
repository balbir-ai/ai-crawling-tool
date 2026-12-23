<?php
namespace Tests\Unit;
use App\Services\Robots;
use PHPUnit\Framework\TestCase;
class RobotsTest extends TestCase {
 public function test_specific_group_overrides_wildcard():void{$r="User-agent: *\nDisallow: /\nUser-agent: OAI-SearchBot\nAllow: /"; $this->assertTrue(Robots::allowed($r,'OAI-SearchBot','/page'));$this->assertFalse(Robots::allowed($r,'GPTBot','/page'));}
 public function test_longest_rule_and_tie():void{$r="User-agent: *\nDisallow: /private*\nAllow: /private/public$";$this->assertTrue(Robots::allowed($r,'GPTBot','/private/public'));$this->assertFalse(Robots::allowed($r,'GPTBot','/private/public/extra'));$this->assertTrue(Robots::allowed("User-agent: *\nDisallow: /a\nAllow: /a",'GPTBot','/a'));}
}
