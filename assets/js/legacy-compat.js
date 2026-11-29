/* Legacy helper functions kept for backward compatibility with older modules */
function makevisible(cur, which) {
	if (!cur || !cur.style) return;
	cur.style.opacity = which == 0 ? '1' : '0.4';
}
function MM_swapImgRestore() {
	var i, x, a = document.MM_sr;
	for (i = 0; a && i < a.length && (x = a[i]) && x.oSrc; i++) x.src = x.oSrc;
}
function MM_preloadImages() {
	var d = document;
	if (d.images) {
		if (!d.MM_p) d.MM_p = [];
		var i, j = d.MM_p.length, a = MM_preloadImages.arguments;
		for (i = 0; i < a.length; i++) {
			if (a[i].indexOf('#') !== 0) { d.MM_p[j] = new Image(); d.MM_p[j++].src = a[i]; }
		}
	}
}
function MM_findObj(n, d) {
	var p, i, x;
	if (!d) d = document;
	if ((p = n.indexOf('?')) > 0 && parent.frames.length) {
		d = parent.frames[n.substring(p + 1)].document;
		n = n.substring(0, p);
	}
	if (!(x = d[n]) && d.all) x = d.all[n];
	for (i = 0; !x && i < d.forms.length; i++) x = d.forms[i][n];
	for (i = 0; !x && d.layers && i < d.layers.length; i++) x = MM_findObj(n, d.layers[i].document);
	if (!x && d.getElementById) x = d.getElementById(n);
	return x;
}
function MM_swapImage() {
	var i, j = 0, x, a = MM_swapImage.arguments;
	document.MM_sr = [];
	for (i = 0; i < (a.length - 2); i += 3) {
		if ((x = MM_findObj(a[i])) != null) {
			document.MM_sr[j++] = x;
			if (!x.oSrc) x.oSrc = x.src;
			x.src = a[i + 2];
		}
	}
}
function MM_displayStatusMsg(msgStr) {
	window.status = msgStr;
	document.MM_returnValue = true;
}
function MM_jumpMenu(targ, selObj, restore) {
	if (!selObj || selObj.selectedIndex < 0) return;
	var url = selObj.options[selObj.selectedIndex].value;
	if (targ === 'parent') window.parent.location = url;
	else if (targ === 'top') window.top.location = url;
	else window.location = url;
	if (restore) selObj.selectedIndex = 0;
}
function MM_jumpMenuGo(selName, targ, restore) {
	var selObj = MM_findObj(selName);
	if (selObj) MM_jumpMenu(targ, selObj, restore);
}
function preload() {}
function showhide(what) {
	if (!what || !what.style) return;
	what.style.display = (what.style.display === 'none') ? '' : 'none';
}
var win = null;
function NewWindow(mypage, myname, w, h, pos) {
	var myleft = 0, mytop = 20;
	if (pos === 'random') {
		myleft = screen.width ? Math.floor(Math.random() * (screen.width - w)) : 100;
		mytop = screen.height ? Math.floor(Math.random() * ((screen.height - h) - 75)) : 100;
	} else if (pos === 'center') {
		myleft = screen.width ? (screen.width - w) / 2 : 100;
		mytop = screen.height ? (screen.height - h) / 2 : 100;
	}
	var settings = 'width=' + w + ',height=' + h + ',top=' + mytop + ',left=' + myleft + ',scrollbars=yes,location=no,directories=no,status=no,menubar=no,toolbar=no,resizable=yes';
	win = window.open(mypage, myname, settings);
	if (win && win.focus) win.focus();
}
