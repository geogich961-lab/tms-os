<?php
$fmtSize=function($b){$b=(int)$b;if($b<1024)return $b.' B';if($b<1048576)return number_format($b/1024,1,',','.') . ' KB';if($b<1073741824)return number_format($b/1048576,1,',','.') . ' MB';return number_format($b/1073741824,2,',','.') . ' GB';};
?>
<?php $title='Cơ sở dữ liệu · TMS OS';$showShell=true;require dirname(__DIR__).'/layouts/header.php';?>
<div class="page-head"><div><p class="eyebrow">Cơ sở dữ liệu · <?=tms_h(($driver ?? 'SQLite'))?></p><h1>Cơ sở dữ liệu</h1></div><button class="btn btn-primary" data-modal-open="db-modal">+ Tạo cơ sở dữ liệu</button></div>
<?php if($flash):?><div data-flash-toast="<?=$flash['type']==='success'?'success':'error'?>" hidden><?=nl2br(tms_h((string)$flash['message']))?></div><?php endif;?>
<?php if($error):?><div class="alert alert-error"><?=tms_h($error)?></div><?php endif;?>

<section class="database-panel" aria-label="Danh sách cơ sở dữ liệu">
  <div class="website-toolbar">
    <label class="website-search"><span class="website-search-label">Tìm kiếm</span><input type="search" data-database-search placeholder="Tìm theo tên hoặc website…" autocomplete="off"></label>
    <span class="website-count" data-database-count><?=count($databases)?>/<?=count($databases)?> cơ sở dữ liệu</span>
  </div>
  <div class="database-list">
  <?php foreach($databases as $db):?>
    <article class="table-card database-row" data-database-row data-search="<?=tms_h(strtolower($db['name'].' '.$db['site'].' '.$db['rel_path']))?>">
      <div class="database-row-main">
        <div class="website-row-title"><h2><?=tms_h($db['name'])?></h2><span class="badge"><?=$db['site']!==''?tms_h($db['site']):'TMS OS'?></span></div>
        <div class="website-row-meta">
        <?php if($driver==='SQLite'):?>
          <span>Dung lượng <strong><?=$fmtSize($db['size'])?></strong></span>
          <span>Bảng <strong><?=$db['tables']===null?'—':(int)$db['tables']?></strong></span>
          <span>Sửa gần nhất <strong><?=$db['mtime']?date('d/m/Y H:i',(int)$db['mtime']):'—'?></strong></span>
          <span class="database-path"><?=tms_h($db['rel_path'])?></span>
        <?php else:?><span>MariaDB</span><?php endif;?>
        </div>
      </div>
      <div class="database-row-actions">
        <button type="button" class="btn btn-primary" data-browse-db="<?=tms_h($db['db_key'])?>">Duyệt dữ liệu</button>
        <form method="post" action="/databases/export"><input type="hidden" name="csrf" value="<?=tms_h($csrf)?>"><?php if($db['path']!==''):?><input type="hidden" name="path" value="<?=tms_h($db['path'])?>"><?php else:?><input type="hidden" name="name" value="<?=tms_h($db['name'])?>"><?php endif;?><button class="btn btn-secondary">Sao lưu</button></form>
        <form method="post" action="/databases/download"><input type="hidden" name="csrf" value="<?=tms_h($csrf)?>"><?php if($db['path']!==''):?><input type="hidden" name="path" value="<?=tms_h($db['path'])?>"><?php else:?><input type="hidden" name="name" value="<?=tms_h($db['name'])?>"><?php endif;?><button class="btn btn-secondary">Xuất file</button></form>
        <details class="database-import"><summary class="btn btn-secondary">Nhập file</summary>
          <form method="post" action="/databases/import" enctype="multipart/form-data" class="database-import-form" data-confirm="Nhập SQL sẽ ghi vào cơ sở dữ liệu <?=tms_h($db['name'])?>. Hệ thống sao lưu trước khi nhập. Tiếp tục?">
            <input type="hidden" name="csrf" value="<?=tms_h($csrf)?>"><?php if($db['path']!==''):?><input type="hidden" name="path" value="<?=tms_h($db['path'])?>"><?php else:?><input type="hidden" name="name" value="<?=tms_h($db['name'])?>"><?php endif;?>
            <input type="file" name="sql" accept=".sql" required aria-label="Chọn file SQL">
            <button class="btn btn-primary">Nhập</button>
          </form>
        </details>
        <form method="post" action="/databases/drop" data-confirm="Xóa cơ sở dữ liệu <?=tms_h($db['name'])?>? File sẽ bị xóa khỏi máy, hệ thống sao lưu trước khi xóa vào thư mục backups/database. Website dùng cơ sở dữ liệu này có thể ngừng hoạt động.">
          <input type="hidden" name="csrf" value="<?=tms_h($csrf)?>"><?php if($db['path']!==''):?><input type="hidden" name="path" value="<?=tms_h($db['path'])?>"><?php else:?><input type="hidden" name="name" value="<?=tms_h($db['name'])?>"><?php endif;?>
          <button class="btn btn-danger-outline">Xóa</button>
        </form>
      </div>
    </article>
  <?php endforeach;?>
  </div>
  <p class="website-empty" data-database-empty hidden>Không tìm thấy cơ sở dữ liệu nào khớp.</p>
  <?php if(!$databases):?><p class="website-empty">Chưa có cơ sở dữ liệu nào trên máy. Bấm “+ Tạo cơ sở dữ liệu” để tạo mới.</p><?php endif;?>
</section>

<?php if($driver==='SQLite'):?>
<section class="table-card database-mariadb" aria-label="MariaDB">
  <h2>MariaDB</h2>
  <p class="muted">MariaDB đang tắt theo chế độ SQLite hiện tại, không phải lỗi. Toàn bộ cơ sở dữ liệu ở trên là SQLite. Muốn dùng MariaDB cần đổi chế độ cơ sở dữ liệu trong phần Dịch vụ rồi bật dịch vụ MariaDB; TMS OS không tự đổi chế độ để tránh ảnh hưởng website đang chạy.</p>
  <a class="btn btn-secondary" href="/services">Mở trang Dịch vụ</a>
</section>
<?php endif;?>

<section class="navdb-browser table-card" id="database-explorer" hidden aria-label="Trình duyệt dữ liệu">
  <div class="navdb-browser-head">
    <div class="navdb-browser-title">
      <h2 id="navdb-browser-title">Duyệt dữ liệu</h2>
      <p class="muted" id="navdb-browser-subtitle"></p>
    </div>
    <button type="button" class="btn btn-secondary" id="navdb-close">Đóng</button>
  </div>
  <div class="navdb-layout">
  <!-- Cột bảng của cơ sở dữ liệu đang duyệt -->
  <aside class="navdb-sidebar" id="navdb-sidebar">
    <div class="navdb-sidebar-head"><span>Bảng</span><button type="button" class="btn btn-ghost btn-small" id="navdb-refresh-sb" title="Làm mới danh sách bảng">↻</button></div>
    <input class="navdb-search-tbl navdb-search" id="navdb-table-search" placeholder="Tìm bảng…" type="search" autocomplete="off" aria-label="Tìm bảng">
    <div class="navdb-db-list" id="navdb-table-list"></div>
  </aside>

  <!-- Workspace -->
  <section class="navdb-workspace">
    <div class="navdb-empty" id="navdb-empty">
      <div class="navdb-empty-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v6c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/><path d="M4 11v6c0 1.7 3.6 3 8 3s8-1.3 8-3v-6"/></svg></div>
      <p><strong>Chưa có bảng nào được mở</strong></p>
      <p class="muted">Chọn một bảng ở cột bên trái để duyệt và chỉnh sửa dữ liệu trực tiếp.</p>
    </div>

    <div class="navdb-panel" id="navdb-panel" hidden>
      <div class="navdb-toolbar">
        <div class="navdb-breadcrumb" id="navdb-breadcrumb"></div>
        <div class="navdb-tabs" role="tablist">
          <button class="navdb-tab active" data-tab="browse" type="button">Dữ liệu</button>
          <button class="navdb-tab" data-tab="sql" type="button">SQL</button>
          <button class="navdb-tab" data-tab="structure" type="button">Cấu trúc</button>
        </div>
      </div>

      <!-- Tab Dữ liệu -->
      <div class="navdb-pane" id="navdb-pane-browse">
        <div class="navdb-tools">
          <div class="navdb-tools-row">
            <button class="btn btn-ghost btn-small" id="navdb-browse-refresh" type="button" title="Làm mới">↻ Làm mới</button>
            <label class="navdb-readonly-wrap" title="Bật để chỉ xem, tắt để chỉnh sửa dữ liệu"><input type="checkbox" id="navdb-readonly" checked> Chỉ đọc</label>
            <span class="navdb-count" id="navdb-count"></span>
            <span class="navdb-pageinfo" id="navdb-pageinfo"></span>
          </div>
          <div class="navdb-tools-row navdb-tools-right">
            <input class="navdb-search" id="navdb-search" type="text" placeholder="Tìm trong bảng... (Ctrl+F)">
            <button class="btn btn-secondary btn-small" id="navdb-insert-btn" type="button" disabled>+ Thêm dòng</button>
            <form method="post" action="/databases/export" id="navdb-export-form" style="display:none"><input type="hidden" name="csrf" value="<?=tms_h($csrf)?>"><input type="hidden" name="name" id="navdb-export-name" value=""></form>
          </div>
        </div>
        <div class="navdb-filterbar hidden" id="navdb-filterbar">
          <label><select id="navdb-filter-col" class="navdb-select"></select></label>
          <select id="navdb-filter-op" class="navdb-select" style="max-width:120px"><option value="LIKE">% chứa %</option><option value="=">= chính xác</option><option value="!=">≠ khác</option><option value="&gt;">&gt; lớn hơn</option><option value="&lt;">&lt; nhỏ hơn</option><option value="&gt;=">≥ lớn hơn hoặc bằng</option><option value="&lt;=">≤ nhỏ hơn hoặc bằng</option><option value="IS NULL">IS NULL</option></select>
          <input type="text" id="navdb-filter-val" class="navdb-input" placeholder="Giá trị">
          <button class="btn btn-ghost btn-small" id="navdb-filter-apply" type="button">Lọc</button>
          <button class="btn btn-ghost btn-small" id="navdb-filter-clear" type="button">Bỏ lọc</button>
        </div>
        <div class="navdb-sortbar" id="navdb-sortbar">
          <span class="muted" style="font-size:.85em">Sắp xếp theo</span>
          <select id="navdb-sort-col" class="navdb-select"></select>
          <select id="navdb-sort-dir" class="navdb-select" style="max-width:110px"><option value="ASC">↑ Tăng dần</option><option value="DESC">↓ Giảm dần</option></select>
        </div>
        <div id="navdb-data-empty" class="navdb-msg" hidden>Chọn bảng để xem dữ liệu.</div>
        <div class="navdb-table-wrap" id="navdb-data-wrap"></div>
        <div class="navdb-pager">
          <button class="btn btn-ghost btn-small" id="navdb-prev" type="button" disabled>← Trang trước</button>
          <span class="muted" style="font-size:.85em" id="navdb-pager-text"></span>
          <button class="btn btn-ghost btn-small" id="navdb-next" type="button" disabled>Trang sau →</button>
        </div>
      </div>

      <!-- Tab SQL -->
      <div class="navdb-pane" id="navdb-pane-sql" hidden>
        <textarea id="navdb-sql-input" class="navdb-sql" placeholder="SELECT * FROM ... LIMIT 100" spellcheck="false"></textarea>
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
          <button class="btn btn-primary" id="navdb-run-btn" type="button">▶ Chạy (Ctrl+Enter)</button>
          <label class="navdb-readonly-wrap" style="margin:0"><input type="checkbox" id="navdb-readonly2"> Chế độ chỉ đọc</label>
          <span class="navdb-count" id="navdb-result-meta"></span>
        </div>
        <div class="navdb-table-wrap" id="navdb-result-wrap"></div>
      </div>

      <!-- Tab Cấu trúc -->
      <div class="navdb-pane" id="navdb-pane-structure" hidden>
        <div class="navdb-struct-head"><span id="navdb-struct-title" class="muted"></span><span id="navdb-struct-meta" class="muted"></span></div>
        <div id="navdb-struct-empty" class="navdb-msg" hidden>Chọn bảng để xem cấu trúc.</div>
        <div class="navdb-table-wrap" id="navdb-struct-wrap"></div>
        <div class="navdb-tools" style="margin-top:12px"><button class="btn btn-ghost btn-small" id="navdb-struct-copyddl" type="button">⧉ Sao chép CREATE TABLE</button></div>
      </div>
    </div>
  </section>
  </div>
</section>

<!-- Modal Thêm dòng -->
<div class="modal" id="navdb-insert-modal"><div class="modal-card"><button class="modal-close" data-modal-close>×</button><h2 id="navdb-insert-h">Thêm dòng vào bảng</h2><form id="navdb-insert-form" class="stack" style="max-height:62vh;overflow:auto"></form></div></div>
<!-- Modal Tạo database -->
<div class="modal" id="db-modal"><div class="modal-card"><button class="modal-close" data-modal-close>×</button><h2>Tạo cơ sở dữ liệu</h2><form method="post" action="/databases/create" class="stack"><input type="hidden" name="csrf" value="<?=tms_h($csrf)?>"><label><span>Tên cơ sở dữ liệu</span><input name="name" placeholder="project_db" pattern="[A-Za-z0-9_]{1,48}" required></label><?php if($driver==='SQLite'):?><label><span>Gắn với website</span><select name="site"><option value="">TMS OS quản lý</option><?php foreach(($sites ?? []) as $siteName):?><option value="<?=tms_h($siteName)?>"><?=tms_h($siteName)?></option><?php endforeach;?></select></label><?php endif;?><button class="btn btn-primary">Tạo cơ sở dữ liệu</button></form></div></div>

<link rel="stylesheet" href="/assets/navdb.css?v=<?=tms_asset_version()?>">
<script>window.TMS_SQL_DBS=<?=json_encode($databases ?? [], JSON_UNESCAPED_UNICODE)?>;window.TMS_SQL_DRIVER=<?=json_encode($driver ?? 'SQLite')?>;</script>
<script defer src="/assets/navdb.js?v=<?=tms_asset_version() ?>"></script>
<?php require dirname(__DIR__).'/layouts/footer.php';?>
