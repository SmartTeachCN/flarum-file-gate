<?php
use Flarum\Extend;
use SmartTeachCN\FileGate\Files;

return [
    (new Extend\Routes('api'))->get('/protected-files/{path:.+}', 'file-gate.read', Files::class),
    (new Extend\Routes('forum'))->get('/assets/files/{path:.+}', 'file-gate.legacy', Files::class),
    (new Extend\Middleware('api'))->add(Files::class),
];
