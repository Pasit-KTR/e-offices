<?php
// v2027.2: TinyMCE 7 (Self-hosted GPL, assets/vendor/tinymce/) in place of FCKeditor / CKEditor 5.
// Drop-in for the FCKeditor PHP class the pages use: new FCKeditor('DETAIL'); ->BasePath, ->Width, ->Height,
// ->Value, ->ToolbarSet; ->Create(). Full MS Word-style menubar & toolbar in Thai, with official Thai fonts.
if (!class_exists('FCKeditor')) {
	class FCKeditor {
		public $InstanceName;
		public $BasePath = 'FCKeditor/';   // unused, kept for legacy compatibility
		public $Width = '100%';
		public $Height = '320';
		public $ToolbarSet = 'Default';
		public $Value = '';
		public $Config = array();
		public $AllowPasteTable = false;

		public function __construct($instanceName) {
			$this->InstanceName = $instanceName;
		}

		public function Create() {
			echo $this->CreateHtml();
		}

		public function CreateHtml() {
			static $loaded = false;
			$id = 'tmce_' . preg_replace('/\W/', '_', $this->InstanceName);
			$w = is_numeric($this->Width) ? $this->Width . 'px' : $this->Width;
			$h_num = is_numeric($this->Height) ? max(320, intval($this->Height) + 120) : 440;

			$font_cfg = function_exists('mo_fonts_load_config') ? mo_fonts_load_config() : array('default_font' => '', 'default_size' => '16pt');
			$def_font = trim((string)($font_cfg['default_font'] ?? ''));
			$def_size = trim((string)($font_cfg['default_size'] ?? '16pt'));
			if (!preg_match('/^\d+(px|pt)$/', $def_size)) $def_size = '16pt';
			$def_font_css = str_replace(array("'", '"', ';', '<', '>'), '', $def_font);

			$families = function_exists('mo_fonts_all_families') ? array_keys(mo_fonts_all_families()) : array();
			if ($def_font_css === '' && !empty($families)) {
				$def_font_css = str_replace(array("'", '"', ';', '<', '>'), '', (string)$families[0]);
			}
			if ($def_font_css === '') $def_font_css = 'Sarabun';
			$ff_parts = array();
			foreach ($families as $fam) {
				$clean = str_replace(array("'", '"', ';', '='), '', (string)$fam);
				if ($clean === '') continue;
				$ff_parts[] = $clean . "='" . $clean . "',Sarabun,sans-serif";
			}
			if (empty($ff_parts)) {
				$ff_parts[] = "Sarabun='Sarabun',sans-serif";
			}
			$font_family_formats = implode(';', $ff_parts);

			$raw_font_css = function_exists('mo_fonts_raw_css') ? mo_fonts_raw_css() : '';
			$content_style = $raw_font_css
				. "html{max-width:100%;overflow-x:hidden;overflow-y:auto;box-sizing:border-box;}"
				. "body{max-width:100%;overflow:visible;box-sizing:border-box;font-family:'{$def_font_css}',Sarabun,sans-serif;font-size:{$def_size};line-height:1.15;margin:14px 18px;color:#000;word-break:normal;overflow-wrap:break-word;text-align:left;}"
				. "p,div,span,li{max-width:100%;word-break:normal;overflow-wrap:break-word;}"
				. "p{margin:0;}"
				. "table{border-collapse:collapse;max-width:100%;}"
				. "table[border]:not([border=\"0\"]) th,table[border]:not([border=\"0\"]) td{border:1px solid #000;}"
				. "th,td{padding:3px 6px;vertical-align:top;word-break:normal;overflow-wrap:break-word;}"
				. "th p,td p{margin:0;}";

			$html = '';
			if (!$loaded) {
				$loaded = true;
				$html .= '<script src="assets/vendor/tinymce/tinymce.min.js"></script>'
					. '<style>'
					. '.mo-tmce-wrap{max-width:100%;min-width:0;overflow:hidden;text-align:left;box-sizing:border-box;}'
					. '.mo-tmce-wrap .tox-tinymce{width:100% !important;max-width:100% !important;border-radius:8px;border:1px solid #cbd5e1;box-sizing:border-box;}'
					. '</style>';
			}

			$cfg_json = json_encode(array(
				'selector'            => '#' . $id,
				'license_key'         => 'gpl',
				'language'            => 'th_TH',
				'language_url'        => 'assets/vendor/tinymce/langs/th_TH.js',
				'height'              => $h_num,
				'width'               => '100%',
				'menubar'             => 'file edit view insert format table tools',
				'contextmenu'         => false,
				'plugins'             => 'advlist autolink lists link charmap preview searchreplace visualblocks code fullscreen insertdatetime table wordcount',
				'toolbar'             => 'undo redo | fontfamily fontsize lineheight | bold italic underline strikethrough | forecolor backcolor removeformat | alignleft aligncenter alignright alignjustify | firstindent outdent indent | bullist numlist | table link charmap hr | searchreplace fullscreen code',
				'toolbar_mode'        => 'wrap',
				'font_family_formats' => $font_family_formats,
				'font_size_formats'   => '12pt 13pt 14pt 15pt 16pt 18pt 20pt 22pt 24pt 28pt 32pt',
				'line_height_formats' => '1 1.15 1.3 1.5 1.6 1.75 2',
				'content_style'       => $content_style,
				'promotion'           => false,
				'branding'            => false,
				'statusbar'           => true,
				'resize'              => true,
				'relative_urls'       => false,
				'remove_script_host'  => false,
				'convert_urls'        => false,
				'valid_elements'      => '*[*]',
				'extended_valid_elements' => '*[*]',
			), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

			$allow_paste_table = !empty($this->AllowPasteTable) ? 'true' : 'false';

			$html .= '<div class="mo-tmce-wrap" style="width:' . htmlspecialchars($w) . ';max-width:100%;">'
				. '<textarea name="' . htmlspecialchars($this->InstanceName) . '" id="' . $id . '">'
				. htmlspecialchars((string)$this->Value, ENT_QUOTES, 'UTF-8') . '</textarea></div>'
				. '<script>(function(){if(typeof tinymce==="undefined")return;'
				. 'var cfg=' . $cfg_json . ';'
				. 'var allowPasteTable=' . $allow_paste_table . ';'
				. 'cfg.document_base_url=window.location.href;'
				. 'cfg.paste_postprocess=function(ed,args){'
				. 'try{'
				. 'var doc=args.node.ownerDocument||document;'
				. 'var junk=args.node.querySelectorAll("style,meta,link,title,xml");'
				. 'for(var ji=junk.length-1;ji>=0;ji--){if(junk[ji].parentNode)junk[ji].parentNode.removeChild(junk[ji]);}'
				. 'var isBlock=function(n){return n&&n.nodeType===1&&/^(P|DIV|TABLE|H[1-6]|UL|OL|LI|BLOCKQUOTE|PRE|HR)$/i.test(n.nodeName);};'
				. 'var unwrapTable=function(tbl){'
				. 'if(!tbl||!tbl.parentNode)return;'
				. 'var frag=doc.createDocumentFragment();'
				. 'var rows=tbl.querySelectorAll("tr");'
				. 'for(var ri=0;ri<rows.length;ri++){'
				. 'var row=rows[ri];'
				. 'if(row.closest&&row.closest("table")!==tbl)continue;'
				. 'var cells=row.children;'
				. 'for(var ci=0;ci<cells.length;ci++){'
				. 'var cell=cells[ci];'
				. 'if(cell.nodeName!=="TD"&&cell.nodeName!=="TH")continue;'
				. 'var hasBlock=false;'
				. 'for(var k=0;k<cell.childNodes.length;k++){if(isBlock(cell.childNodes[k])){hasBlock=true;break;}}'
				. 'if(hasBlock){'
				. 'while(cell.firstChild){frag.appendChild(cell.firstChild);}'
				. '}else{'
				. 'var txt=(cell.textContent||"").replace(/[\s\u00A0\uFEFF]+/g,"");'
				. 'if(txt!==""||cell.querySelector("img,br,hr")){'
				. 'var p=doc.createElement("p");'
				. 'while(cell.firstChild){p.appendChild(cell.firstChild);}'
				. 'frag.appendChild(p);'
				. '}'
				. '}'
				. '}'
				. '}'
				. 'tbl.parentNode.replaceChild(frag,tbl);'
				. '};'
				. 'var tables=args.node.querySelectorAll("table");'
				. 'if(!allowPasteTable){'
				. 'for(var ti=tables.length-1;ti>=0;ti--){unwrapTable(tables[ti]);}'
				. 'return;'
				. '}'
				. 'var isNoBorderVal=function(v){'
				. 'if(!v)return true;'
				. 'var s=String(v).toLowerCase().trim();'
				. 'if(!s||s==="none"||s==="hidden"||s==="initial"||s==="inherit")return true;'
				. 'if(/(^|\s)(none|hidden)(\s|$)/.test(s))return true;'
				. 'var toks=s.split(/\s+/);'
				. 'var hasLen=false,hasPosLen=false;'
				. 'for(var i=0;i<toks.length;i++){'
				. 'var m=toks[i].match(/^(\d+(?:\.\d+)?|\.\d+)(px|pt|cm|mm|in|em|rem)?$/);'
				. 'if(m){hasLen=true;if(parseFloat(m[1])>0)hasPosLen=true;}'
				. '}'
				. 'if(hasLen&&!hasPosLen)return true;'
				. 'return false;'
				. '};'
				. 'var hasVisibleBorder=function(el){'
				. 'if(!el)return false;'
				. 'var bAttr=el.getAttribute("border");'
				. 'if(bAttr!==null&&bAttr!==""&&bAttr!=="0")return true;'
				. 'var st=el.getAttribute("style")||"";'
				. 'if(!st)return false;'
				. 'var decls=st.split(";");'
				. 'for(var i=0;i<decls.length;i++){'
				. 'var d=decls[i].trim();'
				. 'if(!d)continue;'
				. 'var idx=d.indexOf(":");'
				. 'if(idx<0)continue;'
				. 'var p=d.slice(0,idx).trim().toLowerCase();'
				. 'var v=d.slice(idx+1).trim();'
				. 'if(p==="border"||p==="border-top"||p==="border-right"||p==="border-bottom"||p==="border-left"||p==="border-style"||p==="border-width"||/^mso-border(?:-(?:top|right|bottom|left))?-alt$/.test(p)){'
				. 'if(!isNoBorderVal(v))return true;'
				. '}'
				. '}'
				. 'return false;'
				. '};'
				. 'var hasCellBg=function(el){'
				. 'if(!el)return false;'
				. 'var bg=(el.getAttribute("bgcolor")||"").trim().toLowerCase();'
				. 'if(bg&&bg!=="#fff"&&bg!=="#ffffff"&&bg!=="white"&&bg!=="transparent")return true;'
				. 'var st=el.getAttribute("style")||"";'
				. 'var decls=st.split(";");'
				. 'for(var i=0;i<decls.length;i++){'
				. 'var d=decls[i].trim();'
				. 'var idx=d.indexOf(":");'
				. 'if(idx<0)continue;'
				. 'var p=d.slice(0,idx).trim().toLowerCase();'
				. 'var v=d.slice(idx+1).trim().toLowerCase();'
				. 'if((p==="background"||p==="background-color")&&v&&v!=="transparent"&&v!=="none"&&v!=="inherit"&&v!=="initial"&&v!=="#fff"&&v!=="#ffffff"&&v!=="white"&&!/^rgb\(\s*255\s*,\s*255\s*,\s*255\s*\)$/.test(v)){return true;}'
				. '}'
				. 'return false;'
				. '};'
				. 'var parseLenPt=function(val){'
				. 'if(val===null||val===undefined)return 0;'
				. 'var s=String(val).trim();'
				. 'var m=s.match(/^(\d+(?:\.\d+)?|\.\d+)\s*(pt|px|cm|mm|in)?$/i);'
				. 'if(!m)return 0;'
				. 'var n=parseFloat(m[1])||0;'
				. 'if(n<=0)return 0;'
				. 'var u=(m[2]||"").toLowerCase();'
				. 'if(u==="pt")return n;'
				. 'if(u==="cm")return n*28.3465;'
				. 'if(u==="mm")return n*2.83465;'
				. 'if(u==="in")return n*72;'
				. 'return n*0.75;'
				. '};'
				. 'var stripMsoClass=function(el){'
				. 'if(!el||!el.hasAttribute("class"))return;'
				. 'var cls=(el.getAttribute("class")||"").trim();'
				. 'if(!cls){el.removeAttribute("class");return;}'
				. 'var parts=cls.split(/\s+/),kept=[];'
				. 'for(var i=0;i<parts.length;i++){if(parts[i]&&!/^mso/i.test(parts[i]))kept.push(parts[i]);}'
				. 'if(kept.length)el.setAttribute("class",kept.join(" "));'
				. 'else el.removeAttribute("class");'
				. '};'
				. 'var cellAllow={"border":1,"border-top":1,"border-right":1,"border-bottom":1,"border-left":1,"border-color":1,"border-style":1,"border-width":1,"background":1,"background-color":1,"color":1,"text-align":1,"vertical-align":1,"font-size":1,"font-weight":1,"font-style":1,"text-decoration":1};'
				. 'var innerAllow={"color":1,"background-color":1,"text-align":1,"font-size":1,"font-weight":1,"font-style":1,"text-decoration":1};'
				. 'var setMapStyle=function(map,p,v){'
				. 'if(p==="border"){delete map["border-top"];delete map["border-right"];delete map["border-bottom"];delete map["border-left"];}'
				. 'if(p==="background"){delete map["background-color"];}'
				. 'if(Object.prototype.hasOwnProperty.call(map,p))delete map[p];'
				. 'map[p]=v;'
				. '};'
				. 'var cleanStyleMap=function(rawStyle,isCell){'
				. 'var map={};'
				. 'if(!rawStyle)return map;'
				. 'var allow=isCell?cellAllow:innerAllow;'
				. 'var decls=String(rawStyle).split(";");'
				. 'for(var i=0;i<decls.length;i++){'
				. 'var d=decls[i].trim();'
				. 'if(!d)continue;'
				. 'var idx=d.indexOf(":");'
				. 'if(idx<0)continue;'
				. 'var p=d.slice(0,idx).trim().toLowerCase();'
				. 'var v=d.slice(idx+1).trim();'
				. 'if(!p||!v)continue;'
				. 'if(p.indexOf("mso-")===0||p.indexOf("-webkit-")===0||p.indexOf("-moz-")===0)continue;'
				. 'if(!allow[p])continue;'
				. 'if(p==="background"&&/url\s*\(/i.test(v))continue;'
				. 'v=v.replace(/\bwindowtext\b/gi,"#000000").replace(/["\x27]/g,"").trim();'
				. 'if(!v)continue;'
				. 'setMapStyle(map,p,v);'
				. '}'
				. 'return map;'
				. '};'
				. 'var mapToStyleStr=function(map){'
				. 'var out=[];'
				. 'for(var k in map){if(Object.prototype.hasOwnProperty.call(map,k)&&map[k]!=="")out.push(k+": "+map[k]+";");}'
				. 'return out.join(" ");'
				. '};'
				. 'for(var ti=tables.length-1;ti>=0;ti--){'
				. 'var tbl=tables[ti];'
				. 'if(!tbl.parentNode)continue;'
				. 'var directRows=[];'
				. 'var allRows=tbl.querySelectorAll("tr");'
				. 'for(var ri=0;ri<allRows.length;ri++){var r=allRows[ri];if(!r.closest||r.closest("table")===tbl)directRows.push(r);}'
				. 'var directCells=[],rowsCells=[],maxCols=0;'
				. 'for(var ri=0;ri<directRows.length;ri++){'
				. 'var rCells=[],ch=directRows[ri].children,colSum=0;'
				. 'for(var ci=0;ci<ch.length;ci++){'
				. 'var c=ch[ci];'
				. 'if(c.nodeName==="TD"||c.nodeName==="TH"){rCells.push(c);directCells.push(c);colSum+=(parseInt(c.getAttribute("colspan")||"1",10)||1);}'
				. '}'
				. 'rowsCells.push(rCells);'
				. 'if(colSum>maxCols)maxCols=colSum;'
				. '}'
				. 'var borderedCells=0,anyCellBg=false;'
				. 'for(var ci=0;ci<directCells.length;ci++){'
				. 'if(hasVisibleBorder(directCells[ci]))borderedCells++;'
				. 'if(hasCellBg(directCells[ci]))anyCellBg=true;'
				. '}'
				. 'var tblOwnBorder=hasVisibleBorder(tbl);'
				. 'var tableHasBorder=tblOwnBorder||(borderedCells>0);'
				. 'var isDataTable=(maxCols>=2)||tableHasBorder||anyCellBg;'
				. 'if(!isDataTable){unwrapTable(tbl);continue;}'
				. 'var keptColgroup=false;'
				. 'var tblKids=[];'
				. 'for(var ki=0;ki<tbl.children.length;ki++)tblKids.push(tbl.children[ki]);'
				. 'for(var ki=0;ki<tblKids.length;ki++){'
				. 'var kid=tblKids[ki];'
				. 'if(kid.nodeName!=="COLGROUP")continue;'
				. 'var cols=[];'
				. 'for(var ck=0;ck<kid.children.length;ck++){if(kid.children[ck].nodeName==="COL")cols.push(kid.children[ck]);}'
				. 'var okPct=cols.length>0,okLen=cols.length>0,lenSum=0,lenArr=[];'
				. 'for(var ck=0;ck<cols.length;ck++){'
				. 'var colEl=cols[ck];'
				. 'if(colEl.hasAttribute("span")&&(parseInt(colEl.getAttribute("span"),10)||1)>1){okPct=false;okLen=false;break;}'
				. 'var cw=((colEl.style&&colEl.style.width?colEl.style.width:"")||(colEl.getAttribute("width")||"")).trim();'
				. 'if(/^\d+(?:\.\d+)?%$/.test(cw)){okLen=false;}else{okPct=false;var pt=parseLenPt(cw);if(pt>0){lenArr.push(pt);lenSum+=pt;}else{okLen=false;}}'
				. '}'
				. 'if(okPct&&!keptColgroup){'
				. 'for(var ck=0;ck<cols.length;ck++){var pw=((cols[ck].style&&cols[ck].style.width?cols[ck].style.width:"")||cols[ck].getAttribute("width")||"").trim();cols[ck].removeAttribute("width");cols[ck].setAttribute("style","width: "+pw+";");}'
				. 'keptColgroup=true;'
				. '}else if(okLen&&lenSum>0&&!keptColgroup){'
				. 'for(var ck=0;ck<cols.length;ck++){cols[ck].removeAttribute("width");cols[ck].setAttribute("style","width: "+((lenArr[ck]/lenSum)*100).toFixed(2)+"%;");}'
				. 'keptColgroup=true;'
				. '}else{tbl.removeChild(kid);}'
				. '}'
				. 'if(!keptColgroup&&maxCols>=2){'
				. 'for(var ri=0;ri<rowsCells.length;ri++){'
				. 'var rc=rowsCells[ri];'
				. 'if(rc.length!==maxCols)continue;'
				. 'var allSingle=true,allHaveW=true,pts=[],ptSum=0;'
				. 'for(var ci=0;ci<rc.length;ci++){'
				. 'if((parseInt(rc[ci].getAttribute("colspan")||"1",10)||1)!==1){allSingle=false;break;}'
				. 'var cw=(rc[ci].style&&rc[ci].style.width?rc[ci].style.width:"")||(rc[ci].getAttribute("width")||"");'
				. 'var pt=parseLenPt(cw);'
				. 'if(pt<=0){allHaveW=false;break;}'
				. 'pts.push(pt);ptSum+=pt;'
				. '}'
				. 'if(allSingle&&allHaveW&&ptSum>0){'
				. 'var cg=doc.createElement("colgroup");'
				. 'for(var ci=0;ci<pts.length;ci++){var col=doc.createElement("col");col.setAttribute("style","width: "+((pts[ci]/ptSum)*100).toFixed(2)+"%;");cg.appendChild(col);}'
				. 'var insBefore=tbl.firstChild;while(insBefore&&insBefore.nodeName==="CAPTION")insBefore=insBefore.nextSibling;'
				. 'tbl.insertBefore(cg,insBefore);'
				. 'break;'
				. '}'
				. '}'
				. '}'
				. 'tbl.removeAttribute("width");tbl.removeAttribute("height");tbl.removeAttribute("cellspacing");tbl.removeAttribute("cellpadding");tbl.removeAttribute("align");tbl.removeAttribute("valign");tbl.removeAttribute("bgcolor");'
				. 'stripMsoClass(tbl);'
				. 'if(tblOwnBorder||(directCells.length>0&&borderedCells===directCells.length)){tbl.setAttribute("border","1");}else{tbl.removeAttribute("border");}'
				. 'tbl.setAttribute("style","border-collapse: collapse; width: 100%; max-width: 100%; margin: 6px 0;");'
				. 'for(var ri=0;ri<directRows.length;ri++){directRows[ri].removeAttribute("height");directRows[ri].removeAttribute("style");stripMsoClass(directRows[ri]);}'
				. 'for(var ci=0;ci<directCells.length;ci++){'
				. 'var cell=directCells[ci];'
				. 'var smap=cleanStyleMap(cell.getAttribute("style")||"",true);'
				. 'var aAttr=(cell.getAttribute("align")||"").trim().toLowerCase();'
				. 'if(!smap["text-align"]&&/^(left|center|right|justify)$/.test(aAttr))smap["text-align"]=aAttr;'
				. 'var vaAttr=(cell.getAttribute("valign")||"").trim().toLowerCase();'
				. 'if(!smap["vertical-align"]&&/^(top|middle|bottom)$/.test(vaAttr))smap["vertical-align"]=vaAttr;'
				. 'var bgAttr=(cell.getAttribute("bgcolor")||"").replace(/["\x27]/g,"").trim();'
				. 'if(!smap["background-color"]&&!smap["background"]&&bgAttr)smap["background-color"]=bgAttr;'
				. 'if(!smap["vertical-align"])smap["vertical-align"]="top";'
				. 'smap["padding"]="4px 6px";'
				. 'cell.removeAttribute("width");cell.removeAttribute("height");cell.removeAttribute("nowrap");cell.removeAttribute("align");cell.removeAttribute("valign");cell.removeAttribute("bgcolor");'
				. 'stripMsoClass(cell);'
				. 'var finalSt=mapToStyleStr(smap);'
				. 'if(finalSt)cell.setAttribute("style",finalSt);else cell.removeAttribute("style");'
				. 'var inners=cell.querySelectorAll("p,div,span,font,b,strong,i,em,u");'
				. 'for(var ii=0;ii<inners.length;ii++){'
				. 'var inEl=inners[ii];'
				. 'if(inEl.closest&&inEl.closest("td,th")!==cell)continue;'
				. 'stripMsoClass(inEl);'
				. 'if(inEl.nodeName==="FONT")inEl.removeAttribute("face");'
				. 'var inMap=cleanStyleMap(inEl.getAttribute("style")||"",false);'
				. 'if(inEl.nodeName==="P"||inEl.nodeName==="DIV"){var inAlign=(inEl.getAttribute("align")||"").trim().toLowerCase();if(!inMap["text-align"]&&/^(left|center|right|justify)$/.test(inAlign))inMap["text-align"]=inAlign;inEl.removeAttribute("align");}'
				. 'var inStr=mapToStyleStr(inMap);'
				. 'if(inStr)inEl.setAttribute("style",inStr);else inEl.removeAttribute("style");'
				. '}'
				. '}'
				. '}'
				. '}catch(err){}'
				. '};'
				. 'cfg.setup=function(ed){'
				. 'ed.on("init",function(){try{ed.getDoc().documentElement.setAttribute("lang","th");}catch(e){}});'
				. 'var sync=function(){try{ed.save();}catch(e){}};'
				. 'ed.on("change keyup input blur SetContent ExecCommand",sync);'
				. 'var getIndentCm=function(b){'
				. 'var cur=(ed.dom.getStyle(b,"text-indent")||"").trim();'
				. 'if(!cur||cur==="0"||cur==="0px"||cur==="0cm")return 0;'
				. 'var m=cur.match(/^([\d.]+)\s*(cm|mm|px|pt|in)?$/i);'
				. 'if(!m)return 0;'
				. 'var v=parseFloat(m[1])||0,u=(m[2]||"px").toLowerCase();'
				. 'if(u==="cm")return v;'
				. 'if(u==="mm")return v/10;'
				. 'if(u==="in")return v*2.54;'
				. 'if(u==="pt")return v*2.54/72;'
				. 'return v*2.54/96;'
				. '};'
				. 'var TAB_CM=1.25;'
				. 'var adjustFirstIndent=function(delta){'
				. 'var blocks=ed.selection.getSelectedBlocks();'
				. 'if(!blocks||!blocks.length)return;'
				. 'ed.undoManager.transact(function(){'
				. 'for(var i=0;i<blocks.length;i++){'
				. 'var b=blocks[i];'
				. 'if(b.nodeName==="LI"||b.nodeName==="TD"||b.nodeName==="TH")continue;'
				. 'var cur=getIndentCm(b);'
				. 'var nxt=Math.round((cur+delta)*100)/100;'
				. 'if(nxt<=0){ed.dom.setStyle(b,"text-indent","");}'
				. 'else{if(nxt>12)nxt=12;ed.dom.setStyle(b,"text-indent",nxt+"cm");}'
				. '}'
				. '});'
				. 'sync();'
				. '};'
				. 'var isAtBlockStart=function(blk){'
				. 'var rng=ed.selection.getRng();'
				. 'if(!rng||!rng.collapsed)return false;'
				. 'try{'
				. 'var test=ed.getDoc().createRange();'
				. 'test.selectNodeContents(blk);'
				. 'test.setEnd(rng.startContainer,rng.startOffset);'
				. 'return test.toString().replace(/\uFEFF/g,"").length===0;'
				. '}catch(err){return false;}'
				. '};'
				. 'ed.ui.registry.addToggleButton("firstindent",{'
				. 'text:"Tab",'
				. 'tooltip:"ย่อหน้าบรรทัดแรกทีละ 1.25 ซม. (2 Tab = 2.5 ซม. | กด Tab เพิ่ม / กด Backspace ต้นบรรทัด หรือ Shift+Tab ลด)",'
				. 'onAction:function(){adjustFirstIndent(TAB_CM);},'
				. 'onSetup:function(api){'
				. 'var upd=function(){'
				. 'var node=ed.selection.getNode();'
				. 'var blk=ed.dom.getParent(node,"p,div,h1,h2,h3,h4,h5,h6");'
				. 'api.setActive(!!(blk&&getIndentCm(blk)>0));'
				. '};'
				. 'ed.on("NodeChange",upd);'
				. 'return function(){ed.off("NodeChange",upd);};'
				. '}'
				. '});'
				. 'ed.on("NewBlock",function(e){'
				. 'if(e&&e.newBlock&&!ed.dom.getParent(e.newBlock,"td,th,li")){'
				. 'ed.dom.setStyle(e.newBlock,"text-indent","");'
				. '}'
				. '});'
				. 'ed.on("keydown",function(e){'
				. 'var node=ed.selection.getNode();'
				. 'if(ed.dom.getParent(node,"td,th,li"))return;'
				. 'if(e.key==="Enter"&&!e.shiftKey){'
				. 'var prevBlk=ed.dom.getParent(node,"p,div,h1,h2,h3,h4,h5,h6");'
				. 'setTimeout(function(){'
				. 'var curBlk=ed.dom.getParent(ed.selection.getNode(),"p,div,h1,h2,h3,h4,h5,h6");'
				. 'if(curBlk&&curBlk!==prevBlk&&!ed.dom.getParent(curBlk,"td,th,li")){'
				. 'ed.dom.setStyle(curBlk,"text-indent","");'
				. 'sync();'
				. 'ed.nodeChanged();'
				. '}'
				. '},0);'
				. '}else if(e.key==="Tab"){'
				. 'e.preventDefault();'
				. 'adjustFirstIndent(e.shiftKey?-TAB_CM:TAB_CM);'
				. '}else if(e.key==="Backspace"){'
				. 'var blk=ed.dom.getParent(node,"p,div,h1,h2,h3,h4,h5,h6");'
				. 'if(blk&&getIndentCm(blk)>0&&isAtBlockStart(blk)){'
				. 'e.preventDefault();'
				. 'adjustFirstIndent(-TAB_CM);'
				. '}'
				. '}'
				. '});'
				. '};'
				. 'tinymce.init(cfg);'
				. '})();</script>';
			return $html;
		}
	}
}
