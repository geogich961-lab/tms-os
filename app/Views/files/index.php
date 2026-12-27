<?php
$title = 'Tệp tin · TMS OS';
$showShell = true;
require dirname(__DIR__) . '/layouts/header.php';

$root = (string)$listing['root_key'];
$path = (string)$listing['relative'];
$totalItems = count($listing['items']);
$totalDirs = count(array_filter($listing['items'], fn($i) => $i['is_dir']));
$totalFiles = $totalItems - $totalDirs;
$totalFileSize = array_sum(array_map(fn($i) => (int)($i['size'] ?? 0), $listing['items']));
?>

<div class="page-head explorer-page-head">
    <div>
        <p class="eyebrow">Tệp tin</p>
        <h1>Quản lý tệp</h1>
    </div>
    <button type="button" class="btn btn-primary explorer-create-desktop" data-modal-open="create-modal">+ Tạo mới</button>
</div>


<form class="panel-card file-search-bar" method="get" action="/files">
    <input type="hidden" name="root" value="<?=tms_h($root)?>">
    <input type="hidden" name="path" value="<?=tms_h($path)?>">
    <input type="search" name="q" value="<?=tms_h($query??'')?>" placeholder="Tìm tệp hoặc thư mục trong khu vực hiện tại">
    <button class="btn btn-secondary">Tìm kiếm</button>
    <?php if(!empty($query)):?><a class="btn btn-ghost" href="<?=tms_h(tms_url('/files',['root'=>$root,'path'=>$path]))?>">Xóa lọc</a><?php endif;?>
</form>

<?php if (!empty($flash)): ?>
    <div class="alert <?= ($flash['type'] ?? '') === 'success' ? 'alert-success' : 'alert-error' ?>" data-flash-toast="<?=($flash['type']??'')==='success'?'success':'error'?>" hidden>
        <?= tms_h((string)($flash['message'] ?? '')) ?>
    </div>
<?php endif; ?>

<section class="tms-explorer">
    <nav class="explorer-tabs" aria-label="Khu vực lưu trữ">
        <?php foreach ($roots as $key => $dir): ?>
            <a class="explorer-tab <?= $key === $root ? 'active' : '' ?>" href="<?= tms_url('/files', ['root' => $key]) ?>">
                <span class="explorer-tab-icon"><?= $key === 'websites' ? '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>' : ($key === 'backups' ? '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>' : '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><line x1="10" y1="9" x2="8" y2="9"/></svg>') ?></span>
                <span><?= tms_h(ucfirst($key)) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="explorer-content">
        <div class="explorer-topbar">
            <div class="explorer-breadcrumbs" aria-label="Đường dẫn hiện tại">
                <?php foreach ($listing['breadcrumbs'] as $i => $crumb): ?>
                    <?php if ($i > 0): ?><span class="breadcrumb-separator">›</span><?php endif; ?>
                    <a href="<?= tms_url('/files', ['root' => $root, 'path' => $crumb['path']]) ?>">
                        <?= $i === 0 ? '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg> ' : '' ?><?= tms_h($crumb['label']) ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <a class="explorer-trash-link" href="/files/trash" title="Thùng rác — khôi phục mục đã xóa">🗑 Thùng rác<?php if(!empty($trashCount)):?> <b><?= (int)$trashCount ?></b><?php endif;?></a>

            <form method="post" action="/files/upload" enctype="multipart/form-data" class="explorer-upload" id="explorer-upload-form" data-chunked-upload>
                <input type="hidden" name="csrf" value="<?= tms_h($csrf) ?>">
                <input type="hidden" name="root" value="<?= tms_h($root) ?>">
                <input type="hidden" name="path" value="<?= tms_h($path) ?>">
                <label class="explorer-file-picker">
                    <input type="file" name="upload" multiple data-file-picker data-upload-files>
                    <span class="picker-icon">＋</span>
                    <span class="picker-text" data-file-picker-text>Chọn tệp để tải lên</span>
                </label>
                <label class="explorer-file-picker explorer-folder-picker" title="Tải lên cả thư mục (giữ nguyên cấu trúc)">
                    <input type="file" webkitdirectory data-upload-folder>
                    <span class="picker-icon">📁</span>
                </label>
                <button type="button" class="btn btn-secondary" data-modal-open="remote-download-modal" title="Dán URL để server tự tải về">🔗 URL</button>
                <button class="btn btn-primary" type="submit" data-upload-submit>Tải lên</button>
                <div class="explorer-upload-status" data-upload-status hidden aria-live="polite">
                    <div class="explorer-upload-status-row"><span data-upload-message>Đang chuẩn bị upload...</span><strong data-upload-percent>0%</strong></div>
                    <progress data-upload-progress value="0" max="100"></progress>
                    <div class="explorer-upload-queue" data-upload-queue></div>
                </div>
            </form>
        </div>

        <div class="explorer-toolbar" data-explorer-toolbar data-root="<?= tms_h($root) ?>" data-path="<?= tms_h($path) ?>">
            <span class="explorer-summary" data-explorer-summary><?= $totalItems ?> mục (<?= $totalDirs ?> thư mục, <?= $totalFiles ?> tệp) · tệp <?= tms_format_bytes((int)$totalFileSize) ?><?php if($totalDirs): ?> · <button type="button" class="explorer-link-btn" data-dir-size-total>Tính tổng gồm thư mục con</button><?php endif; ?></span>
            <span class="explorer-toolbar-actions">
                <label class="explorer-sort-label">Sắp xếp
                    <select data-explorer-sort aria-label="Sắp xếp danh sách">
                        <option value="name-asc">Tên A → Z</option>
                        <option value="name-desc">Tên Z → A</option>
                        <option value="size-desc">Dung lượng lớn → nhỏ</option>
                        <option value="size-asc">Dung lượng nhỏ → lớn</option>
                        <option value="modified-desc">Sửa gần nhất</option>
                        <option value="modified-asc">Sửa cũ nhất</option>
                        <option value="perms-asc">Quyền</option>
                    </select>
                </label>
                <span class="explorer-view-toggle" role="group" aria-label="Chế độ xem">
                    <button type="button" data-explorer-view="list" aria-pressed="true">Danh sách</button>
                    <button type="button" data-explorer-view="grid" aria-pressed="false">Lưới</button>
                </span>
            </span>
        </div>
        <div class="explorer-columns" aria-hidden="false">
            <span class="explorer-col-check"><input type="checkbox" class="tms-checkbox" data-select-all aria-label="Chọn tất cả"></span>
            <button type="button" class="explorer-col explorer-col-name" data-sort-col="name">Tên <span data-sort-arrow></span></button>
            <button type="button" class="explorer-col explorer-col-size" data-sort-col="size">Dung lượng <span data-sort-arrow></span></button>
            <button type="button" class="explorer-col explorer-col-perms" data-sort-col="perms">Quyền <span data-sort-arrow></span></button>
            <button type="button" class="explorer-col explorer-col-modified" data-sort-col="modified">Ngày sửa <span data-sort-arrow></span></button>
            <span class="explorer-col explorer-col-actions">Thao tác</span>
        </div>
        <div class="explorer-list" id="explorer-list-container" data-drop-zone>
            <div class="explorer-drop-overlay" data-drop-overlay hidden><div class="explorer-drop-hint">📥<br>Thả tệp hoặc thư mục vào đây để tải lên</div></div>
            <?php if ($path !== ''): ?>
                <a class="explorer-item explorer-back" href="<?= tms_url('/files', ['root' => $root, 'path' => dirname($path) === '.' ? '' : dirname($path)]) ?>">
                    <span class="explorer-item-icon">↰</span>
                    <span class="explorer-item-main">
                        <strong>Quay lại</strong>
                        <small>Thư mục trước</small>
                    </span>
                    <span class="explorer-item-arrow">›</span>
                </a>
            <?php endif; ?>

            <?php foreach ($listing['items'] as $item): ?>
                <?php
                $isZip = !$item['is_dir'] && strtolower(pathinfo($item['name'], PATHINFO_EXTENSION)) === 'zip';
                $primaryUrl = $item['is_dir']
                    ? tms_url('/files', ['root' => $root, 'path' => $item['relative']])
                    : (($item['previewable'] ?? false)
                        ? '#xem-truoc'
                        : ($item['editable']
                            ? tms_url('/files/editor', ['root' => $root, 'file' => $item['relative']])
                            : tms_url('/files/download', ['root' => $root, 'file' => $item['relative']])));
                ?>
                <div class="explorer-item" data-explorer-item data-relative="<?= tms_h($item['relative']) ?>" data-name="<?= tms_h($item['name']) ?>" data-is-dir="<?= $item['is_dir'] ? '1' : '0' ?>" data-is-zip="<?= $isZip ? '1' : '0' ?>" data-size="<?= $item['is_dir'] ? -1 : (int)$item['size'] ?>" data-modified="<?= (int)$item['modified'] ?>" data-perms="<?= tms_h((string)($item['perms']['octal'] ?? '')) ?>">
                    <div class="explorer-item-select">
                        <input type="checkbox" class="tms-checkbox" data-select-item value="<?= tms_h($item['relative']) ?>">
                    </div>
                    <a class="explorer-item-open" href="<?= $primaryUrl ?>"<?php if(!empty($item['previewable'])): ?> data-preview-file data-preview-url="<?= tms_h(tms_url('/files/preview', ['root' => $root, 'file' => $item['relative']])) ?>" data-preview-name="<?= tms_h($item['name']) ?>" data-preview-kind="<?= tms_h((string)($item['preview_kind'] ?? '')) ?>" data-preview-edit="<?= !empty($item['editable']) ? tms_h(tms_url('/files/editor', ['root' => $root, 'file' => $item['relative']])) : '' ?>" data-preview-download="<?= tms_h(tms_url('/files/download', ['root' => $root, 'file' => $item['relative']])) ?>"<?php endif; ?>>
                        <span class="explorer-item-icon <?= $item['is_dir'] ? 'folder' : 'file' ?>"><?= $item['is_dir'] ? '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>' : ($isZip ? '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v3"/><path d="M21 16v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-3"/><line x1="4" y1="12" x2="20" y2="12"/></svg>' : '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>') ?></span>
                        <span class="explorer-item-main">
                            <strong><?= tms_h($item['name']) ?></strong>
                            <small>
                                <?= $item['is_dir'] ? 'Thư mục' : tms_format_bytes((int)$item['size']) ?>
                                <span>•</span>
                                <?= tms_h((string)($item['perms']['octal'] ?? '—')) ?>
                                <span>•</span>
                                Sửa lúc <?= date('H:i · d/m/Y', (int)$item['modified']) ?>
                            </small>
                        </span>
                    </a>

                    <span class="explorer-cell explorer-cell-size"><?php if($item['is_dir']): ?><button type="button" class="explorer-link-btn" data-dir-size="<?= tms_h($item['relative']) ?>">Tính dung lượng</button><?php else: ?><?= tms_format_bytes((int)$item['size']) ?><?php endif; ?></span>
                    <span class="explorer-cell explorer-cell-perms" title="<?= tms_h((string)($item['perms']['text'] ?? '')) ?>"><?= tms_h((string)($item['perms']['octal'] ?? '—')) ?></span>
                    <span class="explorer-cell explorer-cell-modified"><?= date('H:i · d/m/Y', (int)$item['modified']) ?></span>
                    <button
                        type="button"
                        class="explorer-more"
                        aria-label="Thao tác với <?= tms_h($item['name']) ?>"
                        data-file-actions
                        data-name="<?= tms_h($item['name']) ?>"
                        data-relative="<?= tms_h($item['relative']) ?>"
                        data-is-dir="<?= $item['is_dir'] ? '1' : '0' ?>"
                        data-is-zip="<?= $isZip ? '1' : '0' ?>"
                        data-download="<?= !$item['is_dir'] ? tms_url('/files/download', ['root' => $root, 'file' => $item['relative']]) : '' ?>"
                        data-preview="<?= !$item['is_dir'] ? tms_url('/files/preview', ['root' => $root, 'file' => $item['relative']]) : '' ?>"
                        data-preview-kind="<?= tms_h((string)($item['preview_kind'] ?? 'unsupported')) ?>"
                        data-open="<?= $item['is_dir'] ? tms_url('/files', ['root' => $root, 'path' => $item['relative']]) : '' ?>"
                        data-edit="<?= !empty($item['editable']) ? tms_url('/files/editor', ['root' => $root, 'file' => $item['relative']]) : '' ?>"
                    >⋮</button>
                </div>
            <?php endforeach; ?>

            <?php if (empty($listing['items'])): ?>
                <div class="explorer-empty">
                    <div>📭</div>
                    <strong>Thư mục trống</strong>
                    <span>Hãy tải tệp lên hoặc tạo mục mới.</span>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<button type="button" class="explorer-fab" data-modal-open="create-modal" aria-label="Tạo mới">＋</button>
<button type="button" class="explorer-use-here" id="explorer-use-here" data-use-here>📥 Dùng thư mục này</button>

<!-- Contextual Toolbar for Batch Operations -->
<div class="explorer-context-toolbar" id="explorer-context-toolbar" hidden>
    <div class="toolbar-info">
        <span class="toolbar-count" id="selected-count">0</span>
        <span class="toolbar-label">mục đã chọn · <span id="selected-size">0 B</span></span>
    </div>
    <div class="toolbar-actions">
        <button type="button" class="btn-icon" id="batch-download" title="Tải xuống hàng loạt (ZIP)">⬇️</button>
        <button type="button" class="btn-icon" id="batch-copy" title="Sao chép">📋</button>
        <button type="button" class="btn-icon" id="batch-move" title="Di chuyển">➡️</button>
        <button type="button" class="btn-icon" id="batch-archive" title="Nén ZIP">📦</button>
        <button type="button" class="btn-icon" id="batch-chmod" title="Phân quyền">🔐</button>
        <button type="button" class="btn-icon danger" id="batch-delete" title="Xóa">🗑️</button>
        <button type="button" class="btn-icon" id="batch-clear" title="Bỏ chọn">✕</button>
    </div>
</div>

<div class="action-sheet" id="file-action-sheet" aria-hidden="true">
    <button type="button" class="action-sheet-backdrop" data-action-sheet-close aria-label="Đóng"></button>
    <section class="action-sheet-panel" role="dialog" aria-modal="true" aria-labelledby="action-sheet-title">
        <div class="action-sheet-handle"></div>
        <div class="action-sheet-header">
            <div class="action-sheet-file-icon" id="action-sheet-icon"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg></div>
            <div>
                <small>Thao tác với</small>
                <h2 id="action-sheet-title">Tệp</h2>
            </div>
            <button type="button" class="action-sheet-close" data-action-sheet-close>×</button>
        </div>

        <div class="action-sheet-actions">
            <a class="sheet-action" id="sheet-open" href="#" hidden>
                <span>📂</span><b>Mở</b>
            </a>
            <a class="sheet-action" id="sheet-edit" href="#" hidden>
                <span>✏️</span><b>Sửa</b>
            </a>
            <button type="button" class="sheet-action" id="sheet-rename">
                <span>✏️</span><b>Đổi tên</b>
            </button>
            <a class="sheet-action" id="sheet-download" href="#">
                <span>⬇️</span><b>Tải xuống</b>
            </a>
            <button type="button" class="sheet-action" id="sheet-preview" hidden>
                <span>👁️</span><b>Xem trước</b>
            </button>
            <form method="post" action="/files/archive" id="sheet-archive-form">
                <input type="hidden" name="csrf" value="<?= tms_h($csrf) ?>">
                <input type="hidden" name="root" value="<?= tms_h($root) ?>">
                <input type="hidden" name="path" value="<?= tms_h($path) ?>">
                <input type="hidden" name="relative" value="">
                <button class="sheet-action" type="submit"><span><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v3"/><path d="M21 16v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-3"/><line x1="4" y1="12" x2="20" y2="12"/></svg></span><b>Tạo ZIP</b></button>
            </form>
            <form method="post" action="/files/extract" id="sheet-extract-form">
                <input type="hidden" name="csrf" value="<?= tms_h($csrf) ?>">
                <input type="hidden" name="root" value="<?= tms_h($root) ?>">
                <input type="hidden" name="path" value="<?= tms_h($path) ?>">
                <input type="hidden" name="relative" value="">
                <button class="sheet-action" type="submit"><span>📦</span><b>Giải nén tại đây</b></button>
            </form>

            <form method="post" action="/files/copy" id="sheet-copy-form">
                <input type="hidden" name="csrf" value="<?= tms_h($csrf) ?>">
                <input type="hidden" name="root" value="<?= tms_h($root) ?>">
                <input type="hidden" name="path" value="<?= tms_h($path) ?>">
                <input type="hidden" name="relative" value="">
                <input type="hidden" name="target_path" value="" data-copy-target>
                <button class="sheet-action" type="button" data-copy-open><span>📋</span><b>Sao chép</b></button>
            </form>
            <form method="post" action="/files/move" id="sheet-move-form">
                <input type="hidden" name="csrf" value="<?= tms_h($csrf) ?>">
                <input type="hidden" name="root" value="<?= tms_h($root) ?>">
                <input type="hidden" name="path" value="<?= tms_h($path) ?>">
                <input type="hidden" name="relative" value="">
                <input type="hidden" name="target_path" value="" data-move-target>
                <button class="sheet-action" type="button" data-move-open><span>➡️</span><b>Di chuyển</b></button>
            </form>
            <form method="post" action="/files/chmod" id="sheet-chmod-form">
                <input type="hidden" name="csrf" value="<?= tms_h($csrf) ?>">
                <input type="hidden" name="root" value="<?= tms_h($root) ?>">
                <input type="hidden" name="path" value="<?= tms_h($path) ?>">
                <input type="hidden" name="relative" value="">
                <input type="hidden" name="recursive" value="0" data-chmod-recursive>
                <input type="hidden" name="mode" value="600" data-chmod-mode>
                <button class="sheet-action" type="button" data-chmod-open><span>🔐</span><b>Phân quyền</b></button>
            </form>

            <button type="button" class="sheet-action" id="sheet-properties">
                <span>ℹ️</span><b>Thuộc tính</b>
            </button>
            <form method="post" action="/files/delete" id="sheet-delete-form" data-confirm="Chuyển mục này vào thùng rác? Bạn có thể khôi phục sau.">
                <input type="hidden" name="csrf" value="<?= tms_h($csrf) ?>">
                <input type="hidden" name="root" value="<?= tms_h($root) ?>">
                <input type="hidden" name="path" value="<?= tms_h($path) ?>">
                <input type="hidden" name="relative" value="">
                <button class="sheet-action danger btn-danger-outline" type="submit"><span>🗑️</span><b>Xóa</b></button>
            </form>
        </div>
        <button type="button" class="sheet-cancel" data-action-sheet-close>Hủy</button>
    </section>
</div>

<div class="modal" id="chmod-modal">
    <div class="modal-card">
        <button class="modal-close" type="button" data-modal-close>×</button>
        <h2>Phân quyền</h2>
        <form method="post" action="/files/perms/apply" id="chmod-apply-form" class="stack">
            <input type="hidden" name="csrf" value="<?= tms_h($csrf) ?>">
            <input type="hidden" name="root" value="<?= tms_h($root) ?>">
            <input type="hidden" name="relative" value="" data-chmod-relative>
            <label><span>Mã quyền (bát phân)</span><input name="mode" value="600" data-chmod-input required pattern="[0-7]{3,4}" maxlength="4"></label>
            <div class="chmod-presets">
                <button type="button" class="chmod-preset" data-chmod-preset="600"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg> 600</button>
                <button type="button" class="chmod-preset" data-chmod-preset="644"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg> 644</button>
                <button type="button" class="chmod-preset" data-chmod-preset="700"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg> 700</button>
                <button type="button" class="chmod-preset" data-chmod-preset="755"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg> 755</button>
            </div>
            <label class="checkbox-label"><input type="checkbox" name="recursive" value="1" data-chmod-recursive-cb> <span>Áp dụng cho tất cả nội dung bên trong (thư mục)</span></label>
            <p class="explorer-hint" data-chmod-target-name></p>
            <button class="btn btn-primary">Cập nhật quyền</button>
        </form>
    </div>
</div>

<div class="modal" id="copy-modal">
    <div class="modal-card">
        <button class="modal-close" type="button" data-modal-close>×</button>
        <h2>Sao chép</h2>
        <form method="post" action="/files/copy" id="copy-apply-form" class="stack">
            <input type="hidden" name="csrf" value="<?= tms_h($csrf) ?>">
            <input type="hidden" name="root" value="<?= tms_h($root) ?>">
            <input type="hidden" name="relative" value="" data-copy-relative>
            <p class="explorer-hint">Đang xem thư mục đích: <b data-copy-target-display>—</b></p>
            <label><span>Sao chép vào thư mục</span><input name="target_path" value="" data-copy-target-input placeholder="ví dụ: thu-muc-dest"></label>
            <label class="checkbox-label"><input type="checkbox" name="overwrite" value="1"> <span>Cho phép ghi đè nếu trùng tên (đổi tên tự động nếu bỏ chọn)</span></label>
            <button class="btn btn-primary">Sao chép tại đây</button>
        </form>
    </div>
</div>

<div class="modal" id="move-modal">
    <div class="modal-card">
        <button class="modal-close" type="button" data-modal-close>×</button>
        <h2>Di chuyển</h2>
        <form method="post" action="/files/move" id="move-apply-form" class="stack">
            <input type="hidden" name="csrf" value="<?= tms_h($csrf) ?>">
            <input type="hidden" name="root" value="<?= tms_h($root) ?>">
            <input type="hidden" name="relative" value="" data-move-relative>
            <p class="explorer-hint">Đang xem thư mục đích: <b data-move-target-display>—</b></p>
            <label><span>Di chuyển vào thư mục</span><input name="target_path" value="" data-move-target-input placeholder="ví dụ: thu-muc-dest"></label>
            <button class="btn btn-primary">Di chuyển tại đây</button>
        </form>
    </div>
</div>
    </section>
</div>

<div class="modal" id="create-modal">
    <div class="modal-card">
        <button class="modal-close" type="button" data-modal-close>×</button>
        <h2>Tạo mới</h2>
        <form method="post" action="/files/create" class="stack">
            <input type="hidden" name="csrf" value="<?= tms_h($csrf) ?>">
            <input type="hidden" name="root" value="<?= tms_h($root) ?>">
            <input type="hidden" name="path" value="<?= tms_h($path) ?>">
            <label><span>Loại</span><select name="kind"><option value="folder">Thư mục</option><option value="file">Tệp</option></select></label>
            <label><span>Tên</span><input name="name" required></label>
            <button class="btn btn-primary">Tạo</button>
        </form>
    </div>
</div>

<div class="modal" id="rename-modal">
    <div class="modal-card">
        <button class="modal-close" type="button" data-modal-close>×</button>
        <h2>Đổi tên</h2>
        <form method="post" action="/files/rename" class="stack">
            <input type="hidden" name="csrf" value="<?= tms_h($csrf) ?>">
            <input type="hidden" name="root" value="<?= tms_h($root) ?>">
            <input type="hidden" name="path" value="<?= tms_h($path) ?>">
            <input type="hidden" name="relative" id="rename-relative">
            <label><span>Tên mới</span><input name="new_name" id="rename-name" required></label>
            <button class="btn btn-primary">Lưu</button>
        </form>
    </div>
</div>

<div class="modal" id="properties-modal">
    <div class="modal-card">
        <button class="modal-close" type="button" data-modal-close>×</button>
        <h2>Thuộc tính</h2>
        <div data-properties-body><p class="muted">Đang tải…</p></div>
    </div>
</div>

<div class="modal" id="preview-modal">
    <div class="modal-card preview-modal-card">
        <button class="modal-close" type="button" data-modal-close>×</button>
        <h2 id="preview-title">Xem trước</h2>
        <div class="preview-body" data-preview-body></div>
        <div class="preview-actions">
            <a class="btn btn-primary" id="preview-edit" href="#" hidden>Sửa</a>
            <a class="btn" id="preview-download" href="#" hidden>Tải xuống</a>
            <button class="btn" type="button" data-modal-close>Đóng</button>
        </div>
    </div>
</div>

<div class="modal" id="remote-download-modal">
    <div class="modal-card">
        <button class="modal-close" type="button" data-modal-close>×</button>
        <h2>Tải tệp từ URL</h2>
        <p class="muted">Dán link trực tiếp — điện thoại/server sẽ tự tải về thư mục hiện tại, không tốn dữ liệu di động của bạn.</p>
        <form class="stack" data-remote-download>
            <input type="hidden" name="csrf" value="<?= tms_h($csrf) ?>">
            <input type="hidden" name="root" value="<?= tms_h($root) ?>">
            <input type="hidden" name="path" value="<?= tms_h($path) ?>">
            <label><span>URL tệp (chỉ http/https)</span><input type="url" name="url" required placeholder="https://example.com/file.zip" inputmode="url" autocomplete="off"></label>
            <div class="explorer-upload-status" data-remote-status hidden aria-live="polite">
                <div class="explorer-upload-status-row"><span data-remote-message>Đang tải về server...</span></div>
                <progress data-remote-progress></progress>
            </div>
            <button class="btn btn-primary" type="submit" data-remote-submit>Tải về thư mục này</button>
        </form>
    </div>
</div>

<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>

