<?php
/* Mục Nhật ký thao tác / Sao lưu & khôi phục cho một nhóm menu; chỉ quản trị viên. Cần $ops_menu_com. */
if(!$func->check_permission()) {
	$opsMenuSvg = '<svg class="nav-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" style="font-size:.85rem;margin-right:.2rem">%s</svg>';
	$opsMenuItems = array(
		'audit' => array('Nhật ký thao tác', '<path d="M15 12h-5M15 8h-5M19 17V5a2 2 0 0 0-2-2H4"/><path d="M8 21h12a2 2 0 0 0 2-2v-1a1 1 0 0 0-1-1H11a1 1 0 0 0-1 1v1a2 2 0 1 1-4 0V5a2 2 0 1 0-4 0v2a1 1 0 0 0 1 1h3"/>', array('audit')),
		'backup' => array('Sao lưu & khôi phục', '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14a9 3 0 0 0 18 0V5"/><path d="M3 12a9 3 0 0 0 18 0"/>', array('backup')),
	);
	foreach($opsMenuItems as $opsMenuAct => $opsMenuItem) { ?>
		<li class="nav-item">
			<a class="nav-link <?=($com == $ops_menu_com && in_array($act, $opsMenuItem[2], true)) ? 'active' : ''?>" href="index.php?com=<?=$ops_menu_com?>&act=<?=$opsMenuAct?>" title="<?=htmlspecialchars($opsMenuItem[0])?>">
				<?=sprintf($opsMenuSvg, $opsMenuItem[1])?><p><?=htmlspecialchars($opsMenuItem[0])?></p>
			</a>
		</li>
<?php }
}
