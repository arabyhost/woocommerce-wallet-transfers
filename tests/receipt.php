<?php
/** Draws a plain sample receipt. It copies no real app's screen. */
$img  = imagecreatetruecolor( 540, 900 );
$ink  = imagecolorallocate( $img, 28, 32, 38 );
$soft = imagecolorallocate( $img, 120, 126, 134 );
imagefill( $img, 0, 0, imagecolorallocate( $img, 246, 247, 249 ) );
imagefilledrectangle( $img, 40, 60, 500, 820, imagecolorallocate( $img, 255, 255, 255 ) );
$text = function ( $x, $y, $size, $line, $color ) use ( $img ) {
	$font = '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf';
	is_file( $font ) ? imagettftext( $img, $size, 0, $x, $y, $color, $font, $line ) : imagestring( $img, 5, $x, $y - 16, $line, $color );
};
$text( 80, 140, 22, 'Sample transfer', $ink );
$text( 80, 250, 34, 'EGP 1,250.00', $ink );
$y = 340;
foreach ( array( 'To' => '01012345678', 'Name' => 'Mona Ahmed', 'Date' => '23 Dec 2026, 14:05', 'Reference' => 'SAMPLE-0001' ) as $k => $v ) {
	$text( 80, $y, 14, $k, $soft );
	$text( 80, $y + 32, 18, $v, $ink );
	$y += 100;
}
imagepng( $img, $argv[1] );
