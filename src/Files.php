<?php
namespace SmartTeachCN\FileGate;

use Flarum\Foundation\Paths;
use Flarum\Http\RequestUtil;
use Flarum\Post\Post;
use Flarum\User\Guest;
use Flarum\User\User;
use FoF\Upload\Access\TagScopedDownloadGate;
use FoF\Upload\File;
use Laminas\Diactoros\Response\EmptyResponse;
use Laminas\Diactoros\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class Files implements MiddlewareInterface, RequestHandlerInterface
{
    private const HEADERS = ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];

    public function __construct(private Paths $paths, private TagScopedDownloadGate $tags) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (!in_array($request->getAttribute('routeName'), ['fof-upload.download', 'fof-upload.download.uuid'], true)) {
            return $handler->handle($request);
        }
        $file = File::where('uuid', $request->getAttribute('routeParameters')['uuid'])->first();
        if ($file && !$this->allowed($file, RequestUtil::getActor($request), false)) {
            throw new \Flarum\User\Exception\PermissionDeniedException();
        }
        return $handler->handle($request)->withHeader('Cache-Control', 'private, no-store');
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $path = rawurldecode($request->getAttribute('routeParameters')['path']);
        $deny = new EmptyResponse(404, self::HEADERS);
        if (preg_match('~(?:^|/)\.{0,2}(?:/|$)|[\x00-\x1f\\\\]~', $path)) {
            return $deny;
        }
        $files = File::where('upload_method', 'local')->where(fn ($q) => $q->where('path', $path)->orWhere('thumbnail_path', $path))->limit(2)->get();
        $file = $files->first();
        if ($files->count() !== 1 || !in_array($path, [$file->path, $file->thumbnail_path], true)) {
            return $deny;
        }
        $target = $this->paths->public.'/assets/files/'.$path;
        if (realpath($target) !== $target || !is_file($target) || !$this->allowed($file, RequestUtil::getActor($request), true)) {
            return $deny;
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($target);
        $inline = in_array($mime, ['image/jpeg','image/png','image/gif','image/webp','image/avif'], true);
        return new Response(fopen($target, 'rb'), 200, self::HEADERS + [
            'Content-Type' => $inline ? $mime : 'application/octet-stream',
            'Content-Disposition' => $inline ? 'inline' : 'attachment',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }

    private function allowed(File $file, User $actor, bool $legacy): bool
    {
        $db = $file->getConnection();
        if ($db->table('file_access_holds')->where('file_id', $file->id)->exists()) {
            return false;
        }
        $ids = $db->table('fof_upload_file_posts')->where('file_id', $file->id)->distinct()->pluck('post_id');
        if ($ids->isEmpty()) {
            // A newly uploaded image needs an owner preview before the post is saved.
            return $actor->isAdmin() || (!$actor->isGuest() && $actor->id === $file->actor_id);
        }
        $posts = Post::whereVisibleTo($actor)->whereIn('posts.id', $ids)->get();
        if ($posts->count() !== $ids->count() || !$this->tags->allows($actor, $file)) {
            return false;
        }
        foreach ($posts as $post) {
            $xml = $post->getRawOriginal('content');
            if (!preg_match('/<(LOGIN|REPLY|LIKE)\b/', $xml)) { continue; }
            $doc = new \DOMDocument();
            if (!$doc->loadXML($xml, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING)) { return false; }
            foreach ((new \DOMXPath($doc))->query('//LOGIN | //REPLY | //LIKE') as $node) {
                $fragment = $doc->saveXML($node);
                if ((str_contains($fragment, $file->uuid) || str_contains(rawurldecode($fragment), $file->path))
                    && !$actor->can('viewMagic'.ucfirst(strtolower($node->nodeName)), $post)) { return false; }
            }
        }
        if (!$legacy || $actor->can('fof-upload.download')) { return true; }
        // Preserve inline public images only if every post is independently public.
        return !$file->hidden && str_starts_with($file->type, 'image/')
            && Post::whereVisibleTo(new Guest())->whereIn('posts.id', $ids)->count() === $ids->count();
    }
}
