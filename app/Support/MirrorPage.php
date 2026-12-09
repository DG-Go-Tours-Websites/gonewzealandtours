<?php

namespace App\Support;

/**
 * The page as it is served before any admin edit is applied: the saved copy of the live page with broken links repaired,
 * the optimiser's clean-up and the forms pointed at this site. Used by the public site and by the content editor in the admin,
 * so the editor lists exactly the text the visitor's page holds.
 */
class MirrorPage
{
    /** The saved file for a URL path, or the template page of a package added in the admin. */
    public static function file(string $path): ?string
    {
        $file = resource_path('mirror/'.($path === '' ? 'index' : $path).'/index.html');
        if (! is_file($file) && preg_match('~^package/([^/]+)$~', $path, $m) && ($tpl = ContentOverrides::templateFor($m[1]))) {
            $file = resource_path('mirror/package/'.$tpl.'/index.html');
        }

        return is_file($file) ? $file : null;
    }

    public static function base(string $path, string $origin, bool $optimize = true): ?string
    {
        $file = self::file($path);
        if ($file === null) {
            return null;
        }
        $html = (string) file_get_contents($file);
        // The live site's own markup has broken links ("https://https://gonewzealandtours.com//blog/", "//blog/"). Once the domain is turned into
        // /mirror/ they read "https:///mirror//blog/" and a browser sends the visitor to a host called "blog". Make them plain /blog/.
        $html = preg_replace('~https?:/{2,3}(?:\\\\?/)mirror(?:\\\\?/)+~', '/mirror/', $html);
        $html = preg_replace('~(?<![:/])/mirror(?:\\\\?/){2,}~', '/mirror/', $html);
        $html = str_replace(['/mirror/', '\\/mirror\\/'], ['/', '\\/'], $html);
        if ($optimize) {
            // Serve-time clean-up for PageSpeed (trackers out, local images, canonical, fixes).
            $html = MirrorOptimizer::optimize($html, '/'.$path.($path === '' ? '' : '/'), $origin);
            // Forms post to this site (not the original owner's), so enquiries reach the admin inbox.
            $html = preg_replace('~("adminAjax":")https?:(?:\\\\?/){2}[^"]*?wp-admin(?:\\\\?/)admin-ajax\.php~', '${1}/wp-admin/admin-ajax.php', $html);
        }

        return $html;
    }
}
