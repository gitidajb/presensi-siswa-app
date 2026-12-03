<div class="p-3 bg-gray-200 border">
    <!-- Main flex container yang responsive -->
    <div class="flex flex-wrap gap-3 items-center relative">
        
        <!-- Upload & Text Section -->
        <div class="flex gap-2">
            <div class="relative">
                <input type="text" name="name" style="border-right: none;" class="menu-editor-keyup block border border-gray-300 px-1 py-1 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500" value="{{$template->name}}">
                <p class="text-xs hidden z-index-1 absolute w-16 bg-white border border-gray-300 dark:border-gray-600 rounded-lg p-2 text-gray-500 dark:text-gray-400 mt-8 whitespace-nowrap">
                    Height
                </p>
            </div>
            <div class="relative">
                <select class="menu-editor-change py-1 text-sm w-18 rounded bg-white border border-gray-300 dark:border-gray-600" data-action="change-card-side">
                    <option value="front" {{ request()->card == 'front' ? 'selected' : '' }} > Front </option>
                    <option value="back" {{ request()->card == 'back' ? 'selected' : '' }} >Back</option>
                </select>
            </div>
            <div class="relative">
                <select id="card-orientation" class="menu-editor-change toggle-info py-1 text-sm rounded bg-white border border-gray-300 dark:border-gray-600" data-action="change-orientation">
                    <option value="landscape">▭ Landscape</option>
                    <option value="portrait">▯ Portrait</option>
                </select>
                <p class="text-xs hidden z-index-1 absolute w-32 bg-white border border-gray-300 dark:border-gray-600 rounded-lg p-2 text-gray-500 dark:text-gray-400 mt-1 whitespace-nowrap">
                    Orientasi kartu
                </p>
            </div>
            @if (request()->card == 'back')
                <div class="relative">
                    <button onclick="$('#card_back').trigger('click')" class="text-start toggle-info py-1 px-3 border  bg-white border-gray-300 dark:border-gray-600" type="button" id="upload-card_back">
                        🖼️ background 
                    </button>
                    <p class="text-xs hidden z-index-1 absolute w-32 bg-white border border-gray-300 dark:border-gray-600 rounded-lg p-2 text-gray-500 dark:text-gray-400 mt-1 whitespace-nowrap">
                        Upload background <br>Format: JPG, PNG. <br>Maksimal 2MB.
                    </p>
                    <input type="file" name="card_back" id="card_back" accept="image/*" class="hidden">
                </div>
            @else
                <div class="relative">
                    <button onclick="$('#card_front').trigger('click')" class="text-start toggle-info py-1 px-3 border  bg-white border-gray-300 dark:border-gray-600" type="button" id="upload-card_front">
                        🖼️ background 
                    </button>
                    <p class="text-xs hidden z-index-1 absolute w-32 bg-white border border-gray-300 dark:border-gray-600 rounded-lg p-2 text-gray-500 dark:text-gray-400 mt-1 whitespace-nowrap">
                        Upload background <br>Format: JPG, PNG. <br>Maksimal 2MB.
                    </p>
                    <input type="file" name="card_front" id="card_front" accept="image/*" class="hidden">
                </div>
            @endif
            
            <div class="relative">
                <select class="menu-editor-change toggle-info py-1 text-sm w-32 rounded bg-white border border-gray-300 dark:border-gray-600" data-action="add-text">
                    <option value=""> ✏️ Teks </option>
                    <option value="[student_name]">student_name</option> 
                    <option value="[nik]">nik</option>
                    <option value="[nisn]">nisn</option>
                    <option value="[nipd]">nipd</option>
                    <option value="[vocational]">vocational</option>
                    <option value="[vocational_code]">vocational_code</option>
                    <option value="[gender]">gender</option>
                    <option value="[religion]">religion</option>
                    <option value="[address]"> address </option>
                    <option value="[place_and_date_of_birth]"> place_and_date_of_birth </option>
                    <option value="[class_name]">class_name</option> 
                    <option value="[phone_number]">phone_number</option> 
                    <option value="[issued_date]">issued_date</option> 
                    <option value="[qr_code]">qr_code</option> 
                    <option value="[barcode]">barcode</option> 
                    <option value="[photo]">photo</option> 
                </select>
                <p class="text-xs hidden z-index-1 absolute w-32 bg-white border border-gray-300 dark:border-gray-600 rounded-lg p-2 text-gray-500 dark:text-gray-400 mt-1 whitespace-nowrap">
                    Text dinamis
                </p>
            </div>
        </div>

        <!-- Zoom Controls -->
        <div class="flex items-center gap-1">
            <button type="button" onclick="zoomOut()" style="height: 28px" class="text-start py-0 px-2 bg-white hover:bg-gray-100 text-sm" title="Zoom Out">−</button>
            <span id="zoom-level" class="text-sm font-medium w-12 text-center">100%</span>
            <button type="button" onclick="zoomIn()" style="height: 28px" class="text-start py-0 px-2 bg-white hover:bg-gray-100 text-sm" title="Zoom In">+</button>
            <button type="button" onclick="resetZoom()" style="height: 28px" class="text-start py-0 px-2 ml-2 bg-white hover:bg-gray-100 text-sm" title="Reset Zoom">Reset</button>
        </div>

        <!-- Undo / Redo -->
        <div class="flex items-center gap-1">
            <button type="button" style="height: 30px" class="menu-editor-click text-start py-1 px-3 border bg-white border-gray-300 dark:border-gray-600 hover:bg-gray-100" data-action="undo" title="Undo (Ctrl+Z)" disabled><i class="fa fa-undo"></i></button>
            <button type="button" style="height: 30px" class="menu-editor-click text-start py-1 px-3 border bg-white border-gray-300 dark:border-gray-600 hover:bg-gray-100" data-action="redo" title="Redo (Ctrl+Y / Ctrl+Shift+Z)" disabled><i class="fa fa-redo"></i></button>
        </div>

        <!-- Snap & garis bantu -->
        <div class="relative">
            <button type="button" id="btn-snap" style="height: 30px" class="menu-editor-click tool-toggle is-on text-start py-1 px-3 border bg-white border-gray-300 dark:border-gray-600" data-action="toggle-snap" title="Garis bantu &amp; snap (tahan Alt untuk menonaktifkan sementara)"><i class="fa fa-magnet"></i></button>
        </div>

        <!-- Action Buttons -->
        <div class="flex gap-2 ml-auto">
            <div class="relative">
                <button type="button" style="height: 30px" class="menu-editor-click text-start py-1 px-3 border bg-white border-gray-300 dark:border-gray-600 hover:bg-gray-100" data-action="toggle-fullscreen" title="Layar penuh / normal"><i class="fa fa-compress"></i></button>
            </div>
            <div class="relative">
                <button type="button" style="height: 30px" class="menu-editor-click toggle-info text-start py-1 px-3 border bg-white border-gray-300 dark:border-gray-600 hover:bg-gray-100" data-action="cancel"><i class="fa fa-arrow-left"></i> <span class="sm:hidden"> Cancel & Back </span> </button>
            </div>
            {{-- <div class="relative">
                <button type="button" style="height: 30px" class="menu-editor-click toggle-info text-start py-1 px-3 border bg-success border-gray-300 dark:border-gray-600 text-white hover:bg-green-600" data-action="preview"><i class="fa fa-eye"></i> <span class="sm:hidden"> Save & Preview </span> </button>
            </div> --}}
            <div class="relative">
                <button type="button" style="height: 30px" class="menu-editor-click toggle-info text-start py-1 px-3 border bg-warning border-gray-300 dark:border-gray-600 text-white hover:bg-blue-600" data-action="save-only"><i class="fa fa-save"></i> <span class="sm:hidden"> Save Only  </span> </button>
            </div>
            <div class="relative">
                <button type="button" style="height: 30px" class="menu-editor-click toggle-info text-start py-1 px-3 border bg-primary text-white border-gray-300 dark:border-gray-600 hover:bg-indigo-600" data-action="save"><i class="fa fa-save"></i> <span class="sm:hidden"> Save & Back </span> </button>
            </div>
        </div>
    </div>

</div>