<?php
/* Copyright (C) 2026		Dolibarr Foundation
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 * or see https://www.gnu.org/
 */

/**
 *      \file       test/phpunit/SecurityStaticTest.php
 *		\ingroup    test
 *      \brief      Static security regression tests of the marketplace module and of its website template.
 *		\remarks	No Dolibarr instance nor database is required. The tests read the sources only.
 *					Each test is linked to a finding id (F01, F02, ...) of the security review.
 *					A failing test means the vulnerable pattern is still present.
 *					To run this script as CLI:  phpunit test/phpunit/SecurityStaticTest.php
 */

use PHPUnit\Framework\TestCase;


/**
 * Class for PHPUnit tests
 */
class SecurityStaticTest extends TestCase
{
	/**
	 * @var array<string,string>	Content of the website pages, indexed by pageurl
	 */
	private static $pages = null;

	/**
	 * Return the root directory of the module
	 *
	 * @return string
	 */
	private static function moduleDir()
	{
		return dirname(dirname(__DIR__));
	}

	/**
	 * Return the content of a file of the module
	 *
	 * @param	string	$relpath	Path relative to the module root
	 * @return	string				Content of file
	 */
	private static function src($relpath)
	{
		$file = self::moduleDir().'/'.$relpath;
		if (!is_file($file)) {
			return '';
		}
		return (string) file_get_contents($file);
	}

	/**
	 * Return the PHP/HTML content of a page of the website template (stored into website_pages.sql)
	 *
	 * @param	string	$pageurl	Value of the column pageurl (ex: 'forgot-password')
	 * @return	string				Content of the page, with __N__ converted into new lines
	 */
	private static function page($pageurl)
	{
		if (self::$pages === null) {
			self::$pages = self::loadPages(self::moduleDir().'/doctemplates/websites/website_template-dolistore/website_pages.sql');
		}
		return isset(self::$pages[$pageurl]) ? self::$pages[$pageurl] : '';
	}

	/**
	 * Parse the INSERT INTO llx_website_page of the website template export
	 *
	 * @param	string	$sqlfile	Path of the SQL file
	 * @return	array<string,string>	Content of pages indexed by pageurl (the first page found wins for a pageurl)
	 */
	private static function loadPages($sqlfile)
	{
		$pages = array();
		$src = (string) file_get_contents($sqlfile);
		$len = strlen($src);
		$offset = 0;
		while (preg_match('/INSERT INTO llx_website_page\(([^)]*)\) VALUES\(/', $src, $m, PREG_OFFSET_CAPTURE, $offset)) {
			$cols = array_map('trim', explode(',', $m[1][0]));
			$i = $m[0][1] + strlen($m[0][0]);
			$vals = array();
			while ($i < $len) {
				while ($src[$i] === ' ') {
					$i++;
				}
				if ($src[$i] === "'") {
					$i++;
					$s = '';
					while ($i < $len) {
						$c = $src[$i];
						if ($c === '\\') {
							$s .= $src[$i + 1];
							$i += 2;
							continue;
						}
						if ($c === "'") {
							if ($src[$i + 1] === "'") {
								$s .= "'";
								$i += 2;
								continue;
							}
							$i++;
							break;
						}
						$s .= $c;
						$i++;
					}
					$vals[] = $s;
				} else {
					$j = $i;
					while ($j < $len && $src[$j] !== ',' && $src[$j] !== ')') {
						$j++;
					}
					$vals[] = trim(substr($src, $i, $j - $i));
					$i = $j;
				}
				while ($src[$i] === ' ') {
					$i++;
				}
				if ($src[$i] === ',') {
					$i++;
					continue;
				}
				break;
			}
			$offset = $i;
			if (count($cols) !== count($vals)) {
				continue;
			}
			$row = array_combine($cols, $vals);
			if (!isset($pages[$row['pageurl']])) {
				$pages[$row['pageurl']] = str_replace('__N__', "\n", $row['content']);
			}
		}
		return $pages;
	}

	/**
	 * Return the body of a PHP function (from its declaration to the next top level function)
	 *
	 * @param	string	$code		PHP code
	 * @param	string	$name		Function name
	 * @return	string				Body (empty if not found)
	 */
	private static function functionBody($code, $name)
	{
		if (!preg_match('/function\s+'.preg_quote($name, '/').'\s*\(.*?(?=\nfunction\s|\z)/s', $code, $m)) {
			return '';
		}
		return $m[0];
	}

	/**
	 * Remove PHP and HTML comments, so commented code is not taken into account
	 *
	 * @param	string	$code		Code
	 * @return	string				Code without comments
	 */
	private static function stripComments($code)
	{
		$code = preg_replace('/<!--.*?-->/s', '', $code);
		$code = preg_replace('#/\*.*?\*/#s', '', $code);
		$code = preg_replace('#(^|[^:"\'])//[^\n]*#', '$1', $code);
		return $code;
	}


	/**
	 * Assert that a regex matches the code (short failure message, the code is not dumped)
	 *
	 * @param	string	$regex		Regular expression
	 * @param	string	$code		Code to scan
	 * @param	string	$message	Message if assertion fails
	 * @return	void
	 */
	private function assertHas($regex, $code, $message)
	{
		$this->assertSame(1, preg_match($regex, $code), $message);
	}

	/**
	 * Assert that a regex does not match the code (short failure message, the code is not dumped)
	 *
	 * @param	string	$regex		Regular expression
	 * @param	string	$code		Code to scan
	 * @param	string	$message	Message if assertion fails
	 * @return	void
	 */
	private function assertHasNot($regex, $code, $message)
	{
		$this->assertSame(0, preg_match($regex, $code), $message);
	}

	/**
	 * The website pages must be found into the SQL export, otherwise all other tests are meaningless
	 *
	 * @return void
	 */
	public function testWebsitePagesAreLoaded()
	{
		foreach (array('_service_download', '_service_page_ajax', '_library_page_lib', 'forgot-password', 'account-information', 'edit-module-product', 'login') as $pageurl) {
			$this->assertNotSame('', self::page($pageurl), 'Page '.$pageurl.' not found into website_pages.sql');
		}
	}

	/**
	 * F01 - The download of a paid module must be bound to the logged customer (session), not to guessable URL parameters.
	 *
	 * @return void
	 */
	public function testF01PaidDownloadIsBoundToSession()
	{
		$code = self::stripComments(self::page('_service_download'));
		$this->assertHasNot("/\\\$user_id\s*=\s*GETPOST\('u'/", $code, 'F01: account id of the paid download comes from the URL (u=...) and no session check is done');
		$this->assertHas("/_SESSION\['user'\]\['id_user'\]/", $code, 'F01: paid download must use the logged account ($_SESSION[\'user\'][\'id_user\'])');
	}

	/**
	 * F02 - A module package must always be validated (allow list of extensions) and moved with dol_move_uploaded_file().
	 *
	 * @return void
	 */
	public function testF02PackageUploadIsAlwaysValidated()
	{
		$edit = self::stripComments(self::page('edit-module-product'));
		$this->assertHasNot('/virtual_product_file\'\]\[\'name\'\]\)\s*&&\s*!empty\(getDolGlobalInt\("MARKETPLACE_ENABLE_DOLIBARR_FEATURES"\)\)/', $edit, 'F02: the package is validated by checkZipFile() only when MARKETPLACE_ENABLE_DOLIBARR_FEATURES is on');

		$lib = self::stripComments(self::page('_library_page_lib'));
		$this->assertHasNot('/(?<!dol_)'.preg_quote("move_uploaded_file(\$object['virtual_product_file']", '/').'/', $lib, 'F02: package is moved with native move_uploaded_file() (no dangerous extension check, no .noexe)');

		$check = self::functionBody($lib, 'checkZipFile');
		$this->assertHasNot('/\\\\\.svg\|/', $check, 'F02: .svg packages are allowed (stored XSS when served inline)');
	}

	/**
	 * F03 - The public file wrapper must not take the Content-Type from the request.
	 * Image uploads must check the content of the file, not only the extension.
	 *
	 * @return void
	 */
	public function testF03WrapperDoesNotTrustTypeParameter()
	{
		$wrapper = self::stripComments(self::src('doctemplates/websites/website_template-dolistore/containers/wrapper.php'));
		$this->assertHasNot("/\\\$type\s*=\s*GETPOST\('type'/", $wrapper, 'F03: wrapper.php uses the Content-Type given by the request (type=text/html => stored XSS)');

		$lib = self::stripComments(self::page('_library_page_lib'));
		$check = self::functionBody($lib, 'checkImage');
		$this->assertHas('/getimagesize\(|finfo_|dol_mimetype\(/', $check, 'F03: checkImage() checks only the file name extension');
	}

	/**
	 * F04 - The password reset link must be built from the configured URL of the website, not from the Host header.
	 *
	 * @return void
	 */
	public function testF04ResetLinkDoesNotUseHostHeader()
	{
		$code = self::stripComments(self::page('forgot-password'));
		$this->assertHasNot('/'.preg_quote("\$_SERVER['HTTP_HOST']", '/').'/', $code, 'F04: reset link uses the Host header (password reset poisoning)');
		$this->assertHasNot('/'.preg_quote("\$_SERVER['REQUEST_URI']", '/').'/', $code, 'F04: reset link reuses the request URI');
	}

	/**
	 * F05 - Changing the login email of an account must require the current password.
	 *
	 * @return void
	 */
	public function testF05EmailChangeRequiresCurrentPassword()
	{
		$code = self::stripComments(self::page('account-information'));
		$this->assertHas('/emailChangeRquest[^;{]*correct_password|correct_password[^;{]*emailChangeRquest/', $code, 'F05: the login email can be changed without the current password');
	}

	/**
	 * F06 - Passwords must never be stored as unsalted MD5, and legacy hashes must be compared in constant time.
	 *
	 * @return void
	 */
	public function testF06NoMd5PasswordStorage()
	{
		$code = self::stripComments(self::page('account-information'));
		$this->assertHasNot('/pass_encoding\s*=\s*"md5"/', $code, 'F06: new password is stored with pass_encoding=md5');
		$this->assertHasNot("/dol_hash\(\\\$customer_new_passwd,\s*'md5'\)/", $code, 'F06: new password is hashed with unsalted md5');

		$lib = self::stripComments(self::page('_library_page_lib'));
		$login = self::functionBody($lib, 'ws_login');
		$this->assertHas('/'.preg_quote('hash_equals(', '/').'/', $login, 'F06: legacy dolistore hash is compared with === (not constant time)');
	}

	/**
	 * F07 - State changing website forms must carry a CSRF token and the actions must check it.
	 * Website pages are not loaded by main.inc.php, so the module provides its own helpers
	 * marketplaceCsrfToken() / marketplaceCheckCsrfToken() (field csrf_token, as "token" is used by the password reset link).
	 *
	 * @return void
	 */
	public function testF07WebsiteFormsHaveCsrfToken()
	{
		$lib = self::stripComments(self::page('_library_page_lib'));
		$this->assertHas('/function\s+marketplaceCheckCsrfToken\s*\(.*hash_equals\(/s', $lib, 'F07: no CSRF check helper (with hash_equals) into _library_page_lib');

		foreach (array('login', 'account-information', 'edit-module-product', 'register', 'forgot-password') as $pageurl) {
			$code = self::stripComments(self::page($pageurl));
			$this->assertHas('/name="csrf_token"\s+value="<\?php\s+(print|echo)\s+marketplaceCsrfToken\(\)/', $code, 'F07: no CSRF token in the form of page '.$pageurl);
			$this->assertHas('/marketplaceCheckCsrfToken\(\)/', $code, 'F07: the CSRF token is not checked by page '.$pageurl);
		}

		$ajax = self::stripComments(self::page('_service_page_ajax'));
		$this->assertSame(3, preg_match_all('/marketplaceCheckCsrfToken\(\)/', $ajax), 'F07: the vendor ajax actions (update_order, add_product_image, delete_image) must check the CSRF token');
	}

	/**
	 * F08 - The session id must be regenerated at login and the session cookie must be hardened.
	 * All pages must start the session with marketplaceSessionStart() (httponly, samesite, secure on https).
	 *
	 * @return void
	 */
	public function testF08SessionHardening()
	{
		$code = self::stripComments(self::page('login'));
		$this->assertHas('/'.preg_quote('session_regenerate_id(true)', '/').'/', $code, 'F08: session id is not regenerated after login (session fixation)');

		$lib = self::stripComments(self::page('_library_page_lib'));
		$this->assertHas('/function\s+marketplaceSessionStart\s*\(.*session\.cookie_httponly.*session_start\(\)/s', $lib, 'F08: no marketplaceSessionStart() helper setting the cookie flags');

		if (self::$pages === null) {
			self::page('');
		}
		foreach (self::$pages as $pageurl => $content) {
			if ($pageurl == '_library_page_lib') {
				continue;
			}
			$this->assertHasNot('/(?<![a-zA-Z_])session_start\(\)/', self::stripComments($content), 'F08: page '.$pageurl.' calls session_start() directly instead of marketplaceSessionStart()');
		}
	}

	/**
	 * F09 - A free download must be limited to modules on sale in the marketplace.
	 *
	 * @return void
	 */
	public function testF09FreeDownloadChecksPublishedProduct()
	{
		$code = self::stripComments(self::page('_service_download'));
		$this->assertHas('/\\$type\s*==\s*"free".*\\$product->status\b/s', $code, 'F09: free download does not check that the product is on sale (unvalidated modules can be downloaded)');
	}

	/**
	 * F10 - The public API must refuse all calls when no key is configured, and compare keys in constant time.
	 *
	 * @return void
	 */
	public function testF10ApiKeyCheck()
	{
		$code = self::stripComments(self::src('class/api_marketplace.class.php'));
		$this->assertHas('/'.preg_quote('empty($this->fixedKey)', '/').'/', $code, 'F10: an empty MARKETPLACE_PUBLIC_API_KEY accepts apikey= (empty string)');
		$this->assertHas('/'.preg_quote('hash_equals(', '/').'/', $code, 'F10: API key is compared with !== (not constant time)');
	}

	/**
	 * F11 - The password reset token must be cleared once used.
	 *
	 * @return void
	 */
	public function testF11ResetTokenIsCleared()
	{
		$code = self::stripComments(self::page('forgot-password'));
		$this->assertHas("/pass_temp\s*=\s*(''|\"\"|null)/i", $code, 'F11: the reset token (pass_temp) is not cleared after the password change');
	}

	/**
	 * F12 - The legacy cart endpoints must be removed or hardened like _service_page_ajax.
	 *
	 * @return void
	 */
	public function testF12LegacyCartEndpoints()
	{
		foreach (array('ajax/shopping_cart.php', 'doctemplates/websites/website_template-dolistore/containers/shopping_cart.php') as $relpath) {
			$code = self::stripComments(self::src($relpath));
			if ($code === '') {
				continue;	// File removed: ok
			}
			$this->assertHasNot('/'.preg_quote("'.\$object->label.'", '/').'/', $code, 'F12: product label printed without escaping in '.$relpath);
			$this->assertHas('/\\$product_qty\s*>=\s*1/', $code, 'F12: quantity is not checked (negative quantities) in '.$relpath);
		}
	}

	/**
	 * F13 - A vendor can only attach its module to the categories proposed by the form (not Versions, Specials, Goodies).
	 *
	 * @return void
	 */
	public function testF13CategoriesAreWhitelisted()
	{
		$code = self::stripComments(self::page('edit-module-product'));
		$this->assertHas('/marketplaceGetSelectableCategoryIds\(\)/', $code, 'F13: categories posted by the vendor are not checked against the categories proposed by the form');
	}

	/**
	 * F14 - The login of the website must be protected against brute force.
	 *
	 * @return void
	 */
	public function testF14LoginBruteForceProtection()
	{
		$lib = self::stripComments(self::page('_library_page_lib'));
		$this->assertHas('/function\s+marketplaceLoginThrottle\s*\(/', $lib, 'F14: no brute force protection helper into _library_page_lib');
		$code = self::stripComments(self::page('login'));
		$this->assertHas('/marketplaceLoginThrottle\(\$customer_email,\s*0\)/', $code, 'F14: the login does not check the number of failed logins');
		$this->assertHas('/marketplaceLoginThrottle\(\$customer_email,\s*1\)/', $code, 'F14: the failed logins are not recorded');
	}

	/**
	 * F18 - Ids used into SQL requests of the website library must be cast.
	 *
	 * @return void
	 */
	public function testF18SqlIdsAreCast()
	{
		$lib = self::stripComments(self::page('_library_page_lib'));
		$this->assertHasNot('/c\.fk_soc = " \. \$(fk_soc|customer_id) \./', $lib, 'F18: fk_soc is not cast into the SQL of ws_refreshCart()/ws_refreshOrder()');
		$this->assertHasNot('/WHERE rowid = " \. \$id;/', $lib, 'F18: id is not cast into the SQL of addProduct()');
	}

	/**
	 * F15 - The CSV export of sales must neutralize spreadsheet formulas.
	 *
	 * @return void
	 */
	public function testF15CsvFormulaInjection()
	{
		$code = self::stripComments(self::page('_service_page_ajax'));
		$this->assertHas('/\[[=+@\\\\-]{4,5}\]/', $code, 'F15: values exported into CSV are not protected against formula injection (=, +, -, @)');
	}

	/**
	 * F17 - The public API must bound the paging parameters.
	 *
	 * @return void
	 */
	public function testF17ApiPagingBounds()
	{
		$code = self::stripComments(self::src('class/api_marketplace.class.php'));
		$this->assertHas('/\$limit\s*<\s*1/', $code, 'F17: limit=0 or a negative limit is accepted (whole category returned)');
		$this->assertHas('/preg_quote\(/', $code, 'F17: search words are used into REGEXP without escaping the regex characters');
	}

	/**
	 * F16 - The sort order of supplierstats must be whitelisted.
	 *
	 * @return void
	 */
	public function testF16SupplierStatsSortOrder()
	{
		$code = self::stripComments(self::src('supplierstats.php'));
		$this->assertHasNot('/" ORDER BY " \. \$sortfield \. " " \. \$sortorder/', $code, 'F16: sortorder is concatenated into ORDER BY without whitelist (use $db->order())');
	}
}
