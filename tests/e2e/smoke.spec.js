/**
 * Front-end smoke + UX regression tests.
 *
 * These are deliberately content-agnostic: they verify that the theme
 * chrome, search suggestions, TOC/heading tools and mobile CTA render and
 * work, without depending on specific post counts.
 */
const { test, expect } = require( '@playwright/test' );

const ROOT = process.env.BLOGPRO_E2E_ROOT || 'https://localhost/wordpress';
// A long article with enough headings to produce a TOC. Falls back to the
// first article found when the slug differs on the target environment.
const LONG_POST =
	ROOT + '/walking-pad-vs-treadmill-which-is-better-for-a-home-office/';

test( 'homepage returns 200 and renders theme chrome', async ( { page } ) => {
	const response = await page.goto( ROOT + '/', { waitUntil: 'domcontentloaded' } );
	expect( response.status() ).toBe( 200 );

	await expect( page.locator( '#main' ).first() ).toBeVisible();
	await expect( page.locator( 'header' ).first() ).toBeVisible();

	const bodyText = await page.locator( 'body' ).innerText();
	expect( bodyText ).not.toContain( 'Fatal error' );
	expect( bodyText ).not.toContain( 'There has been a critical error' );
} );

test( 'live search suggestions, keyboard selection and full results', async ( { page } ) => {
	await page.goto( ROOT + '/', { waitUntil: 'domcontentloaded' } );

	// Search lives in a collapsible header panel (site-wide).
	await page.locator( '.header-search-toggle' ).first().click();
	const input = page.locator( '#header-search input[name="s"]' ).first();
	await input.waitFor( { state: 'visible' } );
	await input.fill( 'best' );

	const option = page.locator( '.bp-search-option' ).first();
	await expect( option ).toBeVisible( { timeout: 20000 } );

	// Arrow key marks the first option active.
	await input.press( 'ArrowDown' );
	await expect( option ).toHaveAttribute( 'aria-selected', 'true' );

	// Submit with the form's own Search button (Chrome's Escape clears
	// type=search fields, so we don't use Escape+Enter here).
	await page.locator( '#header-search form > button[type="submit"]' ).first().click();
	await page.waitForURL( /[?&]s=best/, { timeout: 20000 } );
	await expect( page.locator( 'h1' ).first() ).toContainText( /search/i );
} );

test( 'long article: TOC, heading copy button and related section', async ( { page } ) => {
	// If the known long slug is missing on this environment, use the first
	// post card on the homepage instead.
	let target = LONG_POST;
	let response = await page.goto( target, { waitUntil: 'domcontentloaded' } );
	if ( ! response || response.status() === 404 ) {
		await page.goto( ROOT + '/', { waitUntil: 'domcontentloaded' } );
		const href = await page.locator( 'article a[href]' ).first().getAttribute( 'href' );
		target = href;
		await page.goto( target, { waitUntil: 'domcontentloaded' } );
	}

	await expect( page.locator( 'article .entry-content' ).first() ).toBeVisible();

	// Target the desktop sticky aside; the mobile TOC card is collapsed.
	const tocLink = page.locator( 'aside .bp-toc__link' ).first();
	await expect( tocLink ).toBeVisible( { timeout: 15000 } );

	// Heading deep-link button is progressively enhanced by main.js.
	const copyButton = page.locator( '.entry-content h2[id] .bp-heading-anchor' ).first();
	await copyButton.waitFor( { state: 'attached', timeout: 15000 } );
	await copyButton.click();
	await expect( copyButton ).toHaveClass( /is-copied/, { timeout: 5000 } );

	// TOC anchor click updates the URL hash.
	const hash = await tocLink.getAttribute( 'href' );
	await tocLink.click();
	await expect
		.poll( () => page.evaluate( () => window.location.hash ), { timeout: 5000 } )
		.toBe( hash );

	await expect( page.getByText( /Related Posts/i ).first() ).toBeVisible( { timeout: 10000 } );
} );

test( 'mobile viewport shows the early Keep reading CTA', async ( { page } ) => {
	await page.setViewportSize( { width: 390, height: 844 } );
	await page.goto( LONG_POST, { waitUntil: 'domcontentloaded' } );

	const cta = page.getByText( /Keep reading/i ).first();
	await expect( cta ).toBeVisible( { timeout: 15000 } );
} );

test( 'unknown URL returns a 404 with a search form', async ( { page } ) => {
	const response = await page.goto( ROOT + '/this-page-does-not-exist-' + Date.now() + '/', {
		waitUntil: 'domcontentloaded',
	} );
	expect( response.status() ).toBe( 404 );
	// The 404 template renders its own form inside <main>; the header
	// search panel is collapsed and must not be matched here.
	await expect( page.locator( 'main form[role="search"]' ).first() ).toBeVisible();
} );
