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
				. "table{border-collapse:collapse;max-width:100%;table-layout:fixed;}";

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

			$html .= '<div class="mo-tmce-wrap" style="width:' . htmlspecialchars($w) . ';max-width:100%;">'
				. '<textarea name="' . htmlspecialchars($this->InstanceName) . '" id="' . $id . '">'
				. htmlspecialchars((string)$this->Value, ENT_QUOTES, 'UTF-8') . '</textarea></div>'
				. '<script>(function(){if(typeof tinymce==="undefined")return;'
				. 'var cfg=' . $cfg_json . ';'
				. 'cfg.document_base_url=window.location.href;'
				. 'cfg.paste_postprocess=function(ed,args){'
				. 'try{'
				. 'var doc=args.node.ownerDocument||document;'
				. 'var isBlock=function(n){return n&&n.nodeType===1&&/^(P|DIV|H[1-6]|UL|OL|LI|BLOCKQUOTE|PRE|HR)$/i.test(n.nodeName);};'
				. 'var tables=args.node.querySelectorAll("table");'
				. 'for(var ti=tables.length-1;ti>=0;ti--){'
				. 'var tbl=tables[ti];'
				. 'if(!tbl.parentNode)continue;'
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
