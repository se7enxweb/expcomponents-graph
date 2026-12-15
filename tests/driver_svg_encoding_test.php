<?php
/**
 * ezcGraphSvgDriverEncodingTest
 *
 * Licensed to the Apache Software Foundation (ASF) under one
 * or more contributor license agreements.  See the NOTICE file
 * distributed with this work for additional information
 * regarding copyright ownership.  The ASF licenses this file
 * to you under the Apache License, Version 2.0 (the
 * "License"); you may not use this file except in compliance
 * with the License.  You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing,
 * software distributed under the License is distributed on an
 * "AS IS" BASIS, WITHOUT WARRANTIES OR CONDITIONS OF ANY
 * KIND, either express or implied.  See the License for the
 * specific language governing permissions and limitations
 * under the License.
 *
 * @package Graph
 * @version //autogentag//
 * @subpackage Tests
 * @license http://www.apache.org/licenses/LICENSE-2.0 Apache License, Version 2.0
 */

/**
 * Exposes the protected conversion helper of the SVG driver.
 */
class ezcGraphSvgDriverEncodingTestDriver extends ezcGraphSvgDriver
{
    public static function convert( $string, $method = null )
    {
        return self::convertUtf8ToLatin1( $string, $method );
    }

    public function textWidth( $string, $size )
    {
        return $this->getTextWidth( $string, $size );
    }
}

/**
 * Tests the UTF-8 to ISO-8859-1 conversion the SVG driver uses to estimate
 * text widths: through iconv, through mbstring and in plain PHP.
 *
 * @package Graph
 * @subpackage Tests
 */
class ezcGraphSvgDriverEncodingTest extends \PHPUnit\Framework\TestCase
{
    public static function conversions()
    {
        return array(
            'ASCII' => array( 'Sales 2026', 'Sales 2026' ),
            'empty' => array( '', '' ),
            'Latin-1 letters' => array( "\xc3\xb6\xc3\xa4\xc3\xbc\xc3\x9f", "\xf6\xe4\xfc\xdf" ),
            'U+00FF' => array( "\xc3\xbf", "\xff" ),
            'Euro sign' => array( "a\xe2\x82\xacb", 'a?b' ),
            'CJK' => array( "\xe6\x97\xa5\xe6\x9c\xac", '??' ),
            'four byte character' => array( "x\xf0\x9f\x93\x88y", 'x?y' ),
        );
    }

    public static function invalidSequences()
    {
        return array(
            'lone continuation byte' => array( "a\x80b", 'a?b' ),
            'truncated sequence' => array( "a\xc3", 'a?' ),
            'lead byte followed by ASCII' => array( "\xe6a", '?a' ),
            'invalid lead byte' => array( "\xff", '?' ),
            'overlong slash' => array( "\xc0\xaf", '??' ),
            'surrogate' => array( "\xed\xa0\x80", '???' ),
            'above U+10FFFF' => array( "\xf4\x90\x80\x80", '????' ),
        );
    }

    /**
     * @dataProvider conversions
     */
    public function testPhpConversion( $input, $expected )
    {
        $this->assertSame( $expected, ezcGraphSvgDriverEncodingTestDriver::convert( $input, 'php' ) );
    }

    /**
     * @dataProvider invalidSequences
     */
    public function testPhpConversionOfInvalidUtf8( $input, $expected )
    {
        $this->assertSame( $expected, ezcGraphSvgDriverEncodingTestDriver::convert( $input, 'php' ) );
    }

    /**
     * @dataProvider conversions
     */
    public function testMbstringConversion( $input, $expected )
    {
        if ( !function_exists( 'mb_convert_encoding' ) )
        {
            $this->markTestSkipped( 'The mbstring extension is not loaded.' );
        }
        $this->assertSame( $expected, ezcGraphSvgDriverEncodingTestDriver::convert( $input, 'mbstring' ) );
    }

    /**
     * Characters outside ISO-8859-1 make iconv fail; the conversion then
     * continues in plain PHP and gives the same result.
     *
     * @dataProvider conversions
     */
    public function testIconvConversion( $input, $expected )
    {
        if ( !function_exists( 'iconv' ) )
        {
            $this->markTestSkipped( 'The iconv extension is not loaded.' );
        }
        $this->assertSame( $expected, ezcGraphSvgDriverEncodingTestDriver::convert( $input, 'iconv' ) );
    }

    /**
     * @dataProvider conversions
     */
    public function testDefaultConversion( $input, $expected )
    {
        $this->assertSame( $expected, ezcGraphSvgDriverEncodingTestDriver::convert( $input ) );
    }

    /**
     * @dataProvider invalidSequences
     */
    public function testDefaultConversionOfInvalidUtf8( $input, $expected )
    {
        $this->assertSame( $expected, ezcGraphSvgDriverEncodingTestDriver::convert( $input ) );
    }

    /**
     * The conversion in PHP replaces utf8_decode(); where utf8_decode() is
     * still available without a deprecation, both give the same bytes.
     */
    public function testPhpConversionMatchesUtf8Decode()
    {
        if ( PHP_VERSION_ID >= 80200 || !function_exists( 'utf8_decode' ) )
        {
            $this->markTestSkipped( 'utf8_decode() is deprecated or missing on this PHP version.' );
        }
        $inputs = array( 'Sales 2026', "\xc3\xb6\xc3\xa4\xc3\xbc", "a\xe2\x82\xacb", "\xe6\x97\xa5\xe6\x9c\xac", "x\xf0\x9f\x93\x88y" );
        foreach ( $inputs as $input )
        {
            $this->assertSame( utf8_decode( $input ), ezcGraphSvgDriverEncodingTestDriver::convert( $input, 'php' ), bin2hex( $input ) );
        }
    }

    /**
     * Each character counts once in the estimated text width, also when it
     * is outside ISO-8859-1.
     */
    public function testTextWidthCountsCharacters()
    {
        $driver = new ezcGraphSvgDriverEncodingTestDriver();
        $this->assertEquals(
            $driver->textWidth( 'abc', 10 ),
            $driver->textWidth( "a\xe6\x97\xa5\xc3\xb6", 10 )
        );
    }
}
?>
