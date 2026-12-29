<?php
// Tự tạo 20 hình minh họa văn phòng phẩm pastel (SVG sắc nét, chạy offline) trong thư mục uploads/
function getDemoSvgMap(): array {
    return [
        'demo_but_bi_xanh.svg' => <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="400" height="400" viewBox="0 0 400 400">
  <rect width="400" height="400" fill="#E8F4F2"/>
  <circle cx="200" cy="200" r="135" fill="#FFFFFF" opacity="0.72"/>
  <g transform="rotate(-38 200 200)">
    <rect x="85" y="178" width="185" height="44" rx="22" fill="#4B88C9"/>
    <rect x="242" y="178" width="46" height="44" rx="8" fill="#2F756D"/>
    <polygon points="288,184 332,200 288,216" fill="#DCE6EE"/>
    <polygon points="319,195 332,200 319,205" fill="#1F4E8C"/>
    <rect x="98" y="168" width="76" height="10" rx="5" fill="#2F756D"/>
    <rect x="115" y="186" width="110" height="9" rx="4.5" fill="#FFFFFF" opacity="0.45"/>
    <rect x="70" y="186" width="22" height="28" rx="8" fill="#2F5D8A"/>
  </g>
  <rect x="110" y="302" width="180" height="6" rx="3" fill="#4B88C9" opacity="0.35"/>
</svg>
SVG,
        'demo_but_gel_den.svg' => <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="400" height="400" viewBox="0 0 400 400">
  <rect width="400" height="400" fill="#F2F0F4"/>
  <circle cx="200" cy="200" r="135" fill="#FFFFFF" opacity="0.78"/>
  <g transform="rotate(-42 200 200)">
    <rect x="82" y="180" width="190" height="40" rx="18" fill="#2B3332"/>
    <rect x="218" y="180" width="58" height="40" rx="8" fill="#4F5A58"/>
    <polygon points="276,185 322,200 276,215" fill="#C9D3D2"/>
    <polygon points="312,196 322,200 312,204" fill="#111111"/>
    <rect x="96" y="171" width="70" height="9" rx="4.5" fill="#2F756D"/>
    <rect x="112" y="187" width="88" height="7" rx="3.5" fill="#FFFFFF" opacity="0.3"/>
  </g>
  <g transform="rotate(-24 210 220)" opacity="0.88">
    <rect x="108" y="218" width="160" height="28" rx="14" fill="#5A6664"/>
    <polygon points="268,222 300,232 268,242" fill="#D5DEDE"/>
  </g>
</svg>
SVG,
        'demo_but_da_quang.svg' => <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="400" height="400" viewBox="0 0 400 400">
  <rect width="400" height="400" fill="#FDF1F3"/>
  <circle cx="200" cy="200" r="142" fill="#FFFFFF" opacity="0.75"/>
  <g stroke="#FFFFFF" stroke-width="2">
    <rect x="84" y="118" width="32" height="175" rx="8" fill="#F8BBD0"/>
    <rect x="84" y="102" width="32" height="40" rx="6" fill="#F48FB1"/>
    <rect x="124" y="106" width="32" height="187" rx="8" fill="#FFE0B2"/>
    <rect x="124" y="90" width="32" height="40" rx="6" fill="#FFCC80"/>
    <rect x="164" y="118" width="32" height="175" rx="8" fill="#FFF59D"/>
    <rect x="164" y="102" width="32" height="40" rx="6" fill="#FFEE58"/>
    <rect x="204" y="106" width="32" height="187" rx="8" fill="#B2DFDB"/>
    <rect x="204" y="90" width="32" height="40" rx="6" fill="#4DB6AC"/>
    <rect x="244" y="118" width="32" height="175" rx="8" fill="#BBDEFB"/>
    <rect x="244" y="102" width="32" height="40" rx="6" fill="#64B5F6"/>
    <rect x="284" y="106" width="32" height="187" rx="8" fill="#E1BEE7"/>
    <rect x="284" y="90" width="32" height="40" rx="6" fill="#BA68C8"/>
  </g>
</svg>
SVG,
        'demo_but_may.svg' => <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="400" height="400" viewBox="0 0 400 400">
  <rect width="400" height="400" fill="#EBF2F7"/>
  <circle cx="200" cy="200" r="138" fill="#FFFFFF" opacity="0.78"/>
  <g transform="rotate(-35 200 200)">
    <rect x="78" y="176" width="150" height="48" rx="22" fill="#2F756D"/>
    <rect x="228" y="182" width="34" height="36" fill="#D8B36A"/>
    <path d="M262 182 L328 200 L262 218 Z" fill="#F0D79A" stroke="#C59C4D" stroke-width="2"/>
    <line x1="292" y1="200" x2="328" y2="200" stroke="#7A5E2A" stroke-width="2"/>
    <circle cx="292" cy="200" r="4" fill="#7A5E2A"/>
    <rect x="92" y="166" width="68" height="10" rx="5" fill="#D8B36A"/>
  </g>
  <rect x="256" y="255" width="54" height="58" rx="10" fill="#3B5B78"/>
  <rect x="266" y="242" width="34" height="16" rx="4" fill="#2B3332"/>
  <rect x="266" y="274" width="34" height="22" rx="4" fill="#FFFFFF" opacity="0.88"/>
</svg>
SVG,
        'demo_but_long_mau.svg' => <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="400" height="400" viewBox="0 0 400 400">
  <rect width="400" height="400" fill="#FFF4EC"/>
  <circle cx="200" cy="200" r="142" fill="#FFFFFF" opacity="0.72"/>
  <rect x="90" y="148" width="220" height="150" rx="18" fill="#FFFFFF" stroke="#2F756D" stroke-width="3"/>
  <g>
    <rect x="108" y="96" width="18" height="120" rx="9" fill="#EF5350"/>
    <rect x="132" y="88" width="18" height="128" rx="9" fill="#FFA726"/>
    <rect x="156" y="96" width="18" height="120" rx="9" fill="#FFEE58"/>
    <rect x="180" y="88" width="18" height="128" rx="9" fill="#66BB6A"/>
    <rect x="204" y="96" width="18" height="120" rx="9" fill="#26A69A"/>
    <rect x="228" y="88" width="18" height="128" rx="9" fill="#42A5F5"/>
    <rect x="252" y="96" width="18" height="120" rx="9" fill="#AB47BC"/>
    <rect x="276" y="88" width="18" height="128" rx="9" fill="#EC407A"/>
  </g>
  <rect x="90" y="198" width="220" height="100" rx="16" fill="#2F756D"/>
  <text x="200" y="256" text-anchor="middle" font-family="Arial, sans-serif" font-size="22" font-weight="bold" fill="#FFFFFF">12 COLORS</text>
</svg>
SVG,
        'demo_so_lo_xo.svg' => <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="400" height="400" viewBox="0 0 400 400">
  <rect width="400" height="400" fill="#FCEEF0"/>
  <circle cx="200" cy="200" r="142" fill="#FFFFFF" opacity="0.65"/>
  <rect x="116" y="82" width="186" height="238" rx="16" fill="#2F756D"/>
  <rect x="108" y="82" width="184" height="238" rx="14" fill="#A8D8D2"/>
  <rect x="134" y="114" width="128" height="58" rx="8" fill="#FFFFFF"/>
  <line x1="150" y1="136" x2="246" y2="136" stroke="#2F756D" stroke-width="4" stroke-linecap="round"/>
  <line x1="150" y1="154" x2="220" y2="154" stroke="#E89DAE" stroke-width="4" stroke-linecap="round"/>
  <g fill="#2B3332">
    <rect x="94" y="102" width="28" height="10" rx="5"/>
    <rect x="94" y="130" width="28" height="10" rx="5"/>
    <rect x="94" y="158" width="28" height="10" rx="5"/>
    <rect x="94" y="186" width="28" height="10" rx="5"/>
    <rect x="94" y="214" width="28" height="10" rx="5"/>
    <rect x="94" y="242" width="28" height="10" rx="5"/>
    <rect x="94" y="270" width="28" height="10" rx="5"/>
    <rect x="94" y="296" width="28" height="10" rx="5"/>
  </g>
</svg>
SVG,
        'demo_so_ke_hoach.svg' => <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="400" height="400" viewBox="0 0 400 400">
  <rect width="400" height="400" fill="#F2F7F6"/>
  <circle cx="200" cy="200" r="142" fill="#FFFFFF" opacity="0.8"/>
  <rect x="108" y="78" width="184" height="244" rx="16" fill="#F5C6CE"/>
  <rect x="108" y="78" width="24" height="244" rx="8" fill="#E39AA7"/>
  <rect x="150" y="114" width="120" height="168" rx="8" fill="#FFFFFF" opacity="0.92"/>
  <rect x="150" y="114" width="120" height="32" rx="8" fill="#2F756D"/>
  <text x="210" y="136" text-anchor="middle" font-family="Arial, sans-serif" font-size="14" font-weight="bold" fill="#FFFFFF">PLANNER</text>
  <g stroke="#D8E2E1" stroke-width="2">
    <line x1="164" y1="168" x2="256" y2="168"/>
    <line x1="164" y1="194" x2="256" y2="194"/>
    <line x1="164" y1="220" x2="256" y2="220"/>
    <line x1="164" y1="246" x2="256" y2="246"/>
    <line x1="210" y1="154" x2="210" y2="266"/>
  </g>
  <rect x="262" y="78" width="12" height="244" fill="#2F756D" opacity="0.85"/>
</svg>
SVG,
        'demo_so_cong.svg' => <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="400" height="400" viewBox="0 0 400 400">
  <rect width="400" height="400" fill="#EFF3FC"/>
  <circle cx="200" cy="200" r="142" fill="#FFFFFF" opacity="0.72"/>
  <rect x="102" y="76" width="196" height="248" rx="18" fill="#FFFFFF" stroke="#8FB7DC" stroke-width="4"/>
  <rect x="118" y="92" width="164" height="216" rx="10" fill="#F8FAFF"/>
  <g fill="#D5DEE8" stroke="#6E8BA8" stroke-width="2">
    <circle cx="132" cy="116" r="10"/>
    <circle cx="132" cy="148" r="10"/>
    <circle cx="132" cy="180" r="10"/>
    <circle cx="132" cy="212" r="10"/>
    <circle cx="132" cy="244" r="10"/>
    <circle cx="132" cy="276" r="10"/>
  </g>
  <g stroke="#B8CDE0" stroke-width="3" stroke-linecap="round">
    <line x1="162" y1="126" x2="262" y2="126"/>
    <line x1="162" y1="158" x2="262" y2="158"/>
    <line x1="162" y1="190" x2="262" y2="190"/>
    <line x1="162" y1="222" x2="246" y2="222"/>
    <line x1="162" y1="254" x2="262" y2="254"/>
  </g>
  <rect x="278" y="138" width="22" height="58" rx="6" fill="#2F756D"/>
</svg>
SVG,
        'demo_giay_note.svg' => <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="400" height="400" viewBox="0 0 400 400">
  <rect width="400" height="400" fill="#FFF8E8"/>
  <circle cx="200" cy="200" r="142" fill="#FFFFFF" opacity="0.72"/>
  <rect x="86" y="110" width="120" height="120" rx="8" fill="#F8BBD0" transform="rotate(-8 146 170)"/>
  <rect x="190" y="96" width="120" height="120" rx="8" fill="#B2DFDB" transform="rotate(6 250 156)"/>
  <rect x="116" y="180" width="136" height="126" rx="8" fill="#FFF59D" transform="rotate(4 184 243)"/>
  <rect x="184" y="182" width="124" height="114" rx="8" fill="#D1C4E9" transform="rotate(-6 246 239)"/>
  <rect x="148" y="150" width="106" height="22" rx="4" fill="#FFFFFF" opacity="0.6" transform="rotate(2 201 161)"/>
</svg>
SVG,
        'demo_sticker_set.svg' => <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="400" height="400" viewBox="0 0 400 400">
  <rect width="400" height="400" fill="#FCEEF7"/>
  <circle cx="200" cy="200" r="142" fill="#FFFFFF" opacity="0.75"/>
  <rect x="96" y="80" width="208" height="242" rx="16" fill="#FFFFFF" stroke="#E5B7CE" stroke-width="3"/>
  <circle cx="156" cy="144" r="30" fill="#F8BBD0"/>
  <circle cx="146" cy="140" r="4" fill="#2B3332"/>
  <circle cx="166" cy="140" r="4" fill="#2B3332"/>
  <path d="M148 152 Q156 160 164 152" stroke="#2B3332" stroke-width="3" fill="none" stroke-linecap="round"/>
  <polygon points="244,114 253,134 275,136 258,150 263,172 244,160 225,172 230,150 213,136 235,134" fill="#FFE082"/>
  <rect x="122" y="200" width="84" height="40" rx="20" fill="#B2DFDB"/>
  <text x="164" y="226" text-anchor="middle" font-family="Arial, sans-serif" font-size="15" font-weight="bold" fill="#2F756D">GOOD</text>
  <path d="M244 242 C226 226 218 206 232 198 C240 194 244 202 244 202 C244 202 248 194 256 198 C270 206 262 226 244 242 Z" fill="#F48FB1"/>
  <rect x="128" y="264" width="144" height="28" rx="14" fill="#D1C4E9"/>
  <text x="200" y="283" text-anchor="middle" font-family="Arial, sans-serif" font-size="13" font-weight="bold" fill="#512DA8">HELLO TODAY</text>
</svg>
SVG,
        'demo_giay_a4.svg' => <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="400" height="400" viewBox="0 0 400 400">
  <rect width="400" height="400" fill="#EEF4F8"/>
  <circle cx="200" cy="200" r="142" fill="#FFFFFF" opacity="0.72"/>
  <rect x="108" y="96" width="194" height="222" rx="10" fill="#C9D8E0"/>
  <rect x="98" y="88" width="194" height="222" rx="10" fill="#E3EDF2"/>
  <rect x="88" y="80" width="194" height="222" rx="10" fill="#FFFFFF" stroke="#2F756D" stroke-width="3"/>
  <rect x="88" y="138" width="194" height="90" fill="#2F756D"/>
  <text x="185" y="192" text-anchor="middle" font-family="Arial, sans-serif" font-size="40" font-weight="bold" fill="#FFFFFF">A4</text>
  <text x="185" y="216" text-anchor="middle" font-family="Arial, sans-serif" font-size="14" fill="#D9F0EC">70 GSM • 500 TO</text>
</svg>
SVG,
        'demo_bia_trinh_ky.svg' => <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="400" height="400" viewBox="0 0 400 400">
  <rect width="400" height="400" fill="#EBF6F4"/>
  <circle cx="200" cy="200" r="142" fill="#FFFFFF" opacity="0.75"/>
  <rect x="104" y="88" width="192" height="240" rx="16" fill="#7CC2B9"/>
  <rect x="122" y="114" width="156" height="196" rx="8" fill="#FFFFFF"/>
  <rect x="154" y="74" width="92" height="32" rx="8" fill="#2B3332"/>
  <circle cx="200" cy="84" r="7" fill="#FFFFFF"/>
  <g stroke="#BBD8D4" stroke-width="5" stroke-linecap="round">
    <line x1="142" y1="156" x2="256" y2="156"/>
    <line x1="142" y1="184" x2="256" y2="184"/>
    <line x1="142" y1="212" x2="234" y2="212"/>
    <line x1="142" y1="240" x2="248" y2="240"/>
  </g>
</svg>
SVG,
        'demo_tui_ho_so.svg' => <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="400" height="400" viewBox="0 0 400 400">
  <rect width="400" height="400" fill="#FFF3EF"/>
  <circle cx="200" cy="200" r="142" fill="#FFFFFF" opacity="0.72"/>
  <rect x="92" y="118" width="76" height="36" rx="8" fill="#F8BBD0"/>
  <rect x="162" y="112" width="76" height="42" rx="8" fill="#B2DFDB"/>
  <rect x="232" y="118" width="76" height="36" rx="8" fill="#FFE0B2"/>
  <rect x="78" y="138" width="244" height="174" rx="18" fill="#2F756D"/>
  <rect x="92" y="156" width="216" height="142" rx="12" fill="#FFFFFF" opacity="0.2"/>
  <path d="M78 158 L200 218 L322 158" fill="none" stroke="#FFFFFF" stroke-width="4" opacity="0.8"/>
  <circle cx="200" cy="218" r="16" fill="#FFFFFF"/>
  <circle cx="200" cy="218" r="7" fill="#E39AA7"/>
</svg>
SVG,
        'demo_kep_buom.svg' => <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="400" height="400" viewBox="0 0 400 400">
  <rect width="400" height="400" fill="#EBF5F3"/>
  <circle cx="200" cy="200" r="140" fill="#FFFFFF" opacity="0.78"/>
  <g transform="translate(80, 125)">
    <path d="M40 50 C40 0 80 0 80 50" fill="none" stroke="#5A6664" stroke-width="6"/>
    <path d="M18 52 L102 52 L114 140 L6 140 Z" fill="#2F756D"/>
    <rect x="14" y="50" width="92" height="16" rx="6" fill="#1F504B"/>
  </g>
  <g transform="translate(196, 148) rotate(12 58 60)">
    <path d="M36 44 C36 0 74 0 74 44" fill="none" stroke="#5A6664" stroke-width="6"/>
    <path d="M18 44 L92 44 L104 120 L6 120 Z" fill="#F2AEBC"/>
    <rect x="14" y="42" width="82" height="14" rx="5" fill="#DF859A"/>
  </g>
</svg>
SVG,
        'demo_dap_ghim.svg' => <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="400" height="400" viewBox="0 0 400 400">
  <rect width="400" height="400" fill="#F4F1FC"/>
  <circle cx="200" cy="200" r="142" fill="#FFFFFF" opacity="0.78"/>
  <rect x="86" y="238" width="228" height="32" rx="14" fill="#2B3332"/>
  <rect x="92" y="216" width="206" height="22" rx="6" fill="#C9D3D2"/>
  <g transform="rotate(-18 282 224)">
    <path d="M84 176 L296 176 C312 176 318 190 318 206 L318 228 L84 228 C76 228 72 216 72 200 C72 184 76 176 84 176 Z" fill="#A999D6"/>
    <rect x="108" y="186" width="140" height="10" rx="5" fill="#FFFFFF" opacity="0.45"/>
  </g>
  <rect x="268" y="212" width="38" height="38" rx="19" fill="#2F756D"/>
</svg>
SVG,
        'demo_keo_vp.svg' => <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="400" height="400" viewBox="0 0 400 400">
  <rect width="400" height="400" fill="#E8F4F2"/>
  <circle cx="200" cy="200" r="142" fill="#FFFFFF" opacity="0.78"/>
  <g transform="rotate(-38 200 200)">
    <polygon points="184,186 330,196 184,214" fill="#CFD9DA"/>
    <polygon points="184,214 328,236 184,192" fill="#B5C4C5"/>
    <circle cx="192" cy="200" r="10" fill="#2B3332"/>
    <ellipse cx="122" cy="176" rx="46" ry="26" fill="none" stroke="#2F756D" stroke-width="18"/>
    <ellipse cx="122" cy="228" rx="46" ry="26" fill="none" stroke="#2F756D" stroke-width="18"/>
  </g>
</svg>
SVG,
        'demo_washi_tape.svg' => <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="400" height="400" viewBox="0 0 400 400">
  <rect width="400" height="400" fill="#FDF2F4"/>
  <circle cx="200" cy="200" r="142" fill="#FFFFFF" opacity="0.78"/>
  <circle cx="148" cy="152" r="56" fill="#F8BBD0"/>
  <circle cx="148" cy="152" r="24" fill="#FDF2F4"/>
  <circle cx="256" cy="152" r="56" fill="#80CBC4"/>
  <circle cx="256" cy="152" r="24" fill="#FDF2F4"/>
  <circle cx="148" cy="256" r="56" fill="#FFE082"/>
  <circle cx="148" cy="256" r="24" fill="#FDF2F4"/>
  <circle cx="256" cy="256" r="56" fill="#CE93D8"/>
  <circle cx="256" cy="256" r="24" fill="#FDF2F4"/>
  <g stroke="#FFFFFF" stroke-width="4" opacity="0.65">
    <line x1="120" y1="112" x2="176" y2="112"/>
    <line x1="226" y1="192" x2="286" y2="192"/>
  </g>
</svg>
SVG,
        'demo_dao_roc_giay.svg' => <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="400" height="400" viewBox="0 0 400 400">
  <rect width="400" height="400" fill="#FFF7EB"/>
  <circle cx="200" cy="200" r="142" fill="#FFFFFF" opacity="0.78"/>
  <g transform="rotate(-24 200 200)">
    <rect x="86" y="168" width="168" height="46" rx="18" fill="#F4A7B9"/>
    <polygon points="254,178 326,178 298,204 254,204" fill="#DCE4E7"/>
    <rect x="176" y="176" width="38" height="30" rx="8" fill="#2F756D"/>
    <rect x="110" y="185" width="54" height="12" rx="6" fill="#FFFFFF" opacity="0.55"/>
  </g>
  <rect x="140" y="250" width="128" height="40" rx="20" fill="#FFFFFF" stroke="#2F756D" stroke-width="3"/>
  <circle cx="170" cy="270" r="10" fill="#B2DFDB"/>
  <rect x="190" y="262" width="60" height="16" rx="6" fill="#FFE0B2"/>
</svg>
SVG,
        'demo_hop_but.svg' => <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="400" height="400" viewBox="0 0 400 400">
  <rect width="400" height="400" fill="#F0F5F4"/>
  <circle cx="200" cy="200" r="142" fill="#FFFFFF" opacity="0.75"/>
  <rect x="76" y="152" width="248" height="124" rx="34" fill="#D4ECE8" stroke="#2F756D" stroke-width="3"/>
  <line x1="94" y1="186" x2="306" y2="186" stroke="#2F756D" stroke-width="4" stroke-dasharray="10 6"/>
  <rect x="278" y="176" width="30" height="20" rx="6" fill="#E39AA7"/>
  <rect x="118" y="218" width="164" height="34" rx="10" fill="#FFFFFF" opacity="0.88"/>
  <text x="200" y="241" text-anchor="middle" font-family="Arial, sans-serif" font-size="16" font-weight="bold" fill="#2F756D">STATIONERY</text>
</svg>
SVG,
        'demo_thuoc_ke.svg' => <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" width="400" height="400" viewBox="0 0 400 400">
  <rect width="400" height="400" fill="#EDF4FB"/>
  <circle cx="200" cy="200" r="142" fill="#FFFFFF" opacity="0.78"/>
  <polygon points="88,284 268,284 88,104" fill="#A8D8D2" stroke="#2F756D" stroke-width="3"/>
  <polygon points="118,254 196,254 118,176" fill="#FFFFFF"/>
  <path d="M180,282 A106,106 0 0,1 322,190 L280,282 Z" fill="#F8C8D4" opacity="0.88"/>
  <g stroke="#2F756D" stroke-width="3">
    <line x1="112" y1="284" x2="112" y2="270"/>
    <line x1="142" y1="284" x2="142" y2="266"/>
    <line x1="172" y1="284" x2="172" y2="270"/>
    <line x1="202" y1="284" x2="202" y2="266"/>
    <line x1="232" y1="284" x2="232" y2="270"/>
  </g>
</svg>
SVG,
    ];
}

function generateDemoAssets(string $uploadDir): void {
    if (!is_dir($uploadDir)) {
        @mkdir($uploadDir, 0755, true);
    }
    foreach (getDemoSvgMap() as $filename => $svg) {
        $path = $uploadDir . '/' . $filename;
        if (!is_file($path)) {
            @file_put_contents($path, $svg);
        }
    }
}