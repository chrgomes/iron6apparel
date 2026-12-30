/* Draws the plain, unbranded sample garments in iron6-core/demo/images. Usage: node tools/make-sample-images.js */
const { chromium } = require( 'playwright' );
const fs = require( 'fs' );
const path = require( 'path' );
const out = path.join( __dirname, '../wp-content/plugins/iron6-core/demo/images' );
const colours = { black: '#1b1e21', charcoal: '#4a4f55', grey: '#a3a8ad', white: '#fafafa', red: '#c9171e' };
// Each garment: closed silhouettes (s) and seam lines (l), on an 800 x 1000 canvas.
const g = {
	tee: { s: [ 'M310 215 C340 255 460 255 490 215 L545 235 C610 262 650 320 680 430 L575 470 L556 415 C552 520 556 660 562 790 C460 806 340 806 238 790 C244 660 248 520 244 415 L225 470 L120 430 C150 320 190 262 255 235 Z' ], l: [ 'M310 215 C335 275 465 275 490 215', 'M255 240 C240 300 238 360 244 415', 'M545 240 C560 300 562 360 556 415', 'M238 770 C340 786 460 786 562 770', 'M126 412 L230 452', 'M674 412 L570 452' ] },
	longsleeve: { s: [ 'M315 205 C345 238 455 238 485 205 L540 225 C600 250 620 330 634 440 C650 570 668 680 676 790 L612 800 C590 680 570 560 550 430 C546 540 550 670 554 790 C455 804 345 804 246 790 C250 670 254 540 250 430 C230 560 210 680 188 800 L124 790 C132 680 150 570 166 440 C180 330 200 250 260 225 Z' ], l: [ 'M315 205 C342 256 458 256 485 205', 'M330 240 C270 300 250 360 250 430', 'M470 240 C530 300 550 360 550 430', 'M300 460 C296 580 296 690 300 794', 'M500 460 C504 580 504 690 500 794', 'M128 764 L192 774', 'M672 764 L608 774' ] },
	tank: { s: [ 'M300 190 C305 300 360 350 400 350 C440 350 495 300 500 190 L552 190 C545 300 560 380 600 430 C590 560 592 680 596 800 C470 818 330 818 204 800 C208 680 210 560 200 430 C240 380 255 300 248 190 Z' ], l: [ 'M288 190 C292 315 352 366 400 366 C448 366 508 315 512 190', 'M262 190 C268 310 254 392 214 440', 'M538 190 C532 310 546 392 586 440', 'M204 780 C330 798 470 798 596 780' ] },
	shorts: { s: [ 'M220 290 C340 300 460 300 580 290 C610 420 640 560 660 700 C590 722 500 726 432 716 C424 640 412 570 400 510 C388 570 376 640 368 716 C300 726 210 722 140 700 C160 560 190 420 220 290 Z' ], l: [ 'M214 338 C340 350 460 350 586 338', 'M400 346 L400 510', 'M145 676 C215 698 300 702 370 692', 'M655 676 C585 698 500 702 430 692', 'M386 346 C380 390 378 410 382 430', 'M414 346 C420 390 422 410 418 430', 'M206 370 C230 420 226 460 192 500', 'M594 370 C570 420 574 460 608 500' ] },
	joggers: { s: [ 'M255 150 C350 158 450 158 545 150 C572 320 575 520 548 760 L540 860 L446 860 C440 700 424 520 400 380 C376 520 360 700 354 860 L260 860 L252 760 C225 520 228 320 255 150 Z' ], l: [ 'M250 194 C350 204 450 204 550 194', 'M400 200 L400 380', 'M256 812 L356 812', 'M544 812 L444 812', 'M388 200 C382 250 380 270 384 296', 'M412 200 C418 250 420 270 416 296', 'M246 230 C272 280 268 320 238 360', 'M554 230 C528 280 532 320 562 360' ] },
	pants: { s: [ 'M255 150 C350 158 450 158 545 150 C580 320 590 560 584 860 C540 870 490 870 448 862 C444 700 426 520 400 380 C374 520 356 700 352 862 C310 870 260 870 216 860 C210 560 220 320 255 150 Z' ], l: [ 'M250 190 C350 200 450 200 550 190', 'M400 196 L400 380', 'M217 836 C260 846 310 846 352 838', 'M583 836 C540 846 490 846 448 838', 'M244 230 C272 280 268 320 232 370', 'M556 230 C528 280 532 320 568 370', 'M300 420 C290 560 286 700 288 846', 'M500 420 C510 560 514 700 512 846' ] },
	hoodie: { s: [ 'M300 230 C290 150 345 110 400 110 C455 110 510 150 500 230 L556 252 C620 280 640 360 654 470 C668 590 682 690 690 790 L614 806 C596 700 578 590 562 480 C558 590 562 700 564 810 C460 824 340 824 236 810 C238 700 242 590 238 480 C222 590 204 700 186 806 L110 790 C118 690 132 590 146 470 C160 360 180 280 244 252 Z' ], l: [ 'M326 236 C318 170 352 142 400 142 C448 142 482 170 474 236 C450 280 420 300 400 306 C380 300 350 280 326 236 Z', 'M300 230 C330 290 370 316 400 322 C430 316 470 290 500 230', 'M250 262 C236 330 234 410 238 480', 'M550 262 C564 330 566 410 562 480', 'M290 600 L320 560 L480 560 L510 600 L524 740 L276 740 Z', 'M236 770 C340 784 460 784 564 770', 'M114 756 L192 772', 'M686 756 L608 772', 'M382 316 L378 430', 'M418 316 L422 430' ] },
	bra: { s: [ 'M288 250 L330 246 C340 350 360 400 400 404 C440 400 460 350 470 246 L512 250 C514 350 540 420 610 462 C616 530 610 600 596 660 C470 684 330 684 204 660 C190 600 184 530 190 462 C260 420 286 350 288 250 Z' ], l: [ 'M200 606 C330 632 470 632 600 606', 'M400 420 L400 616', 'M318 250 C326 362 356 418 400 420 C444 418 474 362 482 250', 'M250 440 C290 500 330 560 338 622', 'M550 440 C510 500 470 560 462 622' ] },
	leggings: { s: [ 'M275 140 C350 148 450 148 525 140 C560 270 560 400 530 540 C518 660 512 770 508 870 L436 870 C436 720 426 540 400 370 C374 540 364 720 364 870 L292 870 C288 770 282 660 270 540 C240 400 240 270 275 140 Z' ], l: [ 'M258 224 C350 240 450 240 542 224', 'M400 234 L400 370', 'M292 300 C276 440 300 640 318 868', 'M508 300 C524 440 500 640 482 868', 'M292 848 L364 848', 'M508 848 L436 848' ] },
	crop: { s: [ 'M312 270 C342 306 458 306 488 270 L542 290 C604 316 636 366 660 460 L566 492 L550 452 C552 510 554 570 556 630 C455 646 345 646 244 630 C246 570 248 510 250 452 L234 492 L140 460 C164 366 196 316 258 290 Z' ], l: [ 'M312 270 C338 326 462 326 488 270', 'M258 296 C246 350 246 400 250 452', 'M542 296 C554 350 554 400 550 452', 'M244 608 C345 624 455 624 556 608', 'M146 444 L238 474', 'M654 444 L562 474' ] },
	bag: { s: [ 'M170 460 C176 420 200 404 240 404 L560 404 C600 404 624 420 630 460 L654 660 C656 706 636 726 596 726 L204 726 C164 726 144 706 146 660 Z' ], h: [ 'M290 560 C290 330 330 270 400 270 C470 270 510 330 510 560' ], l: [ 'M190 446 L610 446', 'M262 404 L250 726', 'M538 404 L550 726', 'M330 540 L470 540 L470 680 L330 680 Z' ] },
	shaker: { s: [ 'M300 330 L500 330 L476 800 C474 822 460 830 440 830 L360 830 C340 830 326 822 324 800 Z', 'M286 250 L514 250 L508 340 L292 340 Z', 'M330 200 L410 200 L416 252 L324 252 Z' ], h: [ 'M430 246 C440 180 520 180 510 250' ], l: [ 'M290 312 L510 312', 'M308 430 L350 430', 'M311 490 L340 490', 'M314 550 L352 550', 'M317 610 L342 610', 'M320 670 L354 670' ] },
	socks: { s: [ 'M250 170 L380 170 L384 560 C386 620 372 650 340 690 L262 800 C240 828 200 834 172 814 C142 792 140 756 160 726 L240 600 C252 580 256 560 255 530 Z', 'M450 170 L580 170 L584 560 C586 620 572 650 540 690 L462 800 C440 828 400 834 372 814 C342 792 340 756 360 726 L440 600 C452 580 456 560 455 530 Z' ], l: [ 'M250 226 L380 226', 'M450 226 L580 226', 'M252 262 L381 262', 'M452 262 L581 262', 'M300 640 C330 640 356 630 380 606', 'M500 640 C530 640 556 630 580 606', 'M166 716 C196 712 230 738 244 776', 'M366 716 C396 712 430 738 444 776' ] },
	belt: { s: [ 'M150 430 C150 340 270 300 400 300 C530 300 650 340 650 430 L650 600 C650 690 530 730 400 730 C270 730 150 690 150 600 Z' ], l: [ 'M150 430 C150 520 270 560 400 560 C530 560 650 520 650 430', 'M172 440 C190 520 290 546 400 546 C510 546 610 520 628 440', 'M168 616 C190 690 290 714 400 714 C510 714 610 690 632 616', 'M330 552 L330 724', 'M470 552 L470 724', 'M350 590 L450 590 L450 690 L350 690 Z', 'M400 590 L400 690' ] },
	cap: { s: [ 'M210 560 C200 400 280 300 410 300 C540 300 610 390 612 530 C660 560 716 600 730 640 C700 664 640 650 590 632 C470 596 330 596 214 606 Z' ], l: [ 'M410 300 C350 370 330 470 338 584', 'M410 300 C480 370 510 450 512 560', 'M212 566 C340 552 490 540 612 530', 'M402 292 L420 292', 'M610 540 C660 572 700 604 728 640' ] },
};
function svg( item, hex, name ) {
	const light = name === 'white' || name === 'grey';
	const seam = light ? 'rgba(0,0,0,.28)' : 'rgba(255,255,255,.24)';
	const shapes = item.s.join( ' ' );
	return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 800 1000" width="1000" height="1250">
<defs><linearGradient id="bg" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#e6e7e9"/><stop offset="1" stop-color="#cfd2d5"/></linearGradient>
<linearGradient id="sh" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#000" stop-opacity=".30"/><stop offset=".3" stop-color="#fff" stop-opacity=".10"/><stop offset=".55" stop-color="#fff" stop-opacity=".02"/><stop offset="1" stop-color="#000" stop-opacity=".34"/></linearGradient>
<filter id="bl" x="-30%" y="-30%" width="160%" height="160%"><feGaussianBlur stdDeviation="22"/></filter>
<filter id="fold" x="0" y="0" width="100%" height="100%"><feTurbulence type="fractalNoise" baseFrequency=".006 .0022" numOctaves="3" seed="6"/><feColorMatrix values="0 0 0 0 0  0 0 0 0 0  0 0 0 0 0  1.6 0 0 0 -.62"/></filter>
<clipPath id="c"><path d="${ shapes }"/></clipPath></defs>
<rect width="800" height="1000" fill="url(#bg)"/>
<path d="${ shapes }" transform="translate(14 30)" fill="#000" opacity=".30" filter="url(#bl)"/>
${ ( item.h || [] ).map( ( d ) => `<path d="${ d }" fill="none" stroke="${ hex }" stroke-width="22"/><path d="${ d }" fill="none" stroke="#000" stroke-opacity=".25" stroke-width="6"/>` ).join( '' ) }
<path d="${ shapes }" fill="${ hex }"/>
<g clip-path="url(#c)"><rect width="800" height="1000" fill="url(#sh)" opacity="${ light ? .45 : .8 }"/><rect width="800" height="1000" filter="url(#fold)" opacity="${ light ? .22 : .5 }"/></g>
<path d="${ item.l.join( ' ' ) }" fill="none" stroke="${ seam }" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
</svg>`;
}
( async () => {
	const php = fs.readFileSync( path.join( out, '../catalogue.php' ), 'utf8' );
	const want = new Set();
	for ( const row of php.matchAll( /array\( 'I6-.*?array\( ([^)]*) \).*?, [\d.]+, '(\w+)'/g ) ) {
		row[ 1 ].split( ',' ).forEach( ( c ) => want.add( row[ 2 ] + '-' + c.trim().replace( /'/g, '' ).toLowerCase() ) );
	}
	const browser = await chromium.launch();
	const page = await browser.newPage();
	for ( const key of want ) {
		const [ item, colour ] = key.split( '-' );
		const data = await page.evaluate( async ( markup ) => {
			const img = new Image();
			img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent( markup );
			await img.decode();
			const c = document.createElement( 'canvas' );
			c.width = 1000;
			c.height = 1250;
			c.getContext( '2d' ).drawImage( img, 0, 0 );
			return c.toDataURL( 'image/webp', 0.82 );
		}, svg( g[ item ], colours[ colour ], colour ) );
		fs.writeFileSync( path.join( out, key + '.webp' ), Buffer.from( data.split( ',' )[ 1 ], 'base64' ) );
	}
	await page.setViewportSize( { width: 1200, height: 900 } );
	if ( process.argv[ 2 ] ) {
		const files = fs.readdirSync( out );
		await page.setContent( files.map( ( f ) => `<img width=145 src="data:image/webp;base64,${ fs.readFileSync( path.join( out, f ) ).toString( 'base64' ) }">` ).join( '' ) );
		await page.screenshot( { path: process.argv[ 2 ], fullPage: true } );
	}
	await browser.close();
	console.log( want.size + ' images' );
} )();
