<?php

use Rishadblack\WireBootstrap\Tests\BrowserTestCase;
use Rishadblack\WireBootstrap\Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature');
pest()->extend(BrowserTestCase::class)->in('Browser');
