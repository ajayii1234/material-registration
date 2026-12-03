@php
    $readonly = $readonly ?? false;
    $material = $material ?? null;

    $value = fn (string $field) => old($field, $material?->{$field} ?? '');

    $selected = function (string $field) use ($material) {
        $current = old($field, $material?->{$field} ?? []);

        return array_map('strval', is_array($current) ? $current : []);
    };

    $checked = fn (string $field, string $option) => in_array((string) $option, $selected($field), true);

    $rawAlternatives = old('alternative_uoms', $material?->alternative_uoms ?? []);
    $alternativeRows = array_slice(
        array_pad(is_array($rawAlternatives) ? $rawAlternatives : [], 3, ['x' => '', 'aun' => '', 'y' => '', 'bun' => '']),
        0,
        3
    );

    $show = fn ($v) => filled($v) ? $v : '—';
@endphp

<div class="form-sheet">
    <div class="sheet-head">
        <div class="sheet-brand">
            <span class="sheet-brand-title">EUROMEGA</span>
            <span class="sheet-brand-sub">ATLANTIC NIGERIA LIMITED</span>
        </div>
        <h1>Material Registration Form</h1>
    </div>

    <div class="top-grid">
        <div class="field">
            <label for="description">Description</label>
            @if ($readonly)
                <div class="cell-value">{{ $show($material?->description) }}</div>
            @else
                <input id="description" type="text" name="description" value="{{ $value('description') }}">
            @endif
        </div>

        <div class="field">
            <label for="material_id">Material ID</label>
            @if ($readonly)
                <div class="cell-value">{{ $show($material?->material_id) }}</div>
            @else
                <input id="material_id" type="text" name="material_id" value="{{ $value('material_id') }}">
            @endif
        </div>

        <div class="field">
            <label for="short_text">Short Text</label>
            @if ($readonly)
                <div class="cell-value">{{ $show($material?->short_text) }}</div>
            @else
                <input id="short_text" type="text" name="short_text" value="{{ $value('short_text') }}">
            @endif
        </div>

        <div class="field">
            <label for="ref">Ref</label>
            @if ($readonly)
                <div class="cell-value">{{ $show($material?->ref) }}</div>
            @else
                <input id="ref" type="text" name="ref" value="{{ $value('ref') }}">
            @endif
        </div>

    </div>

    <div class="columns">
        <section class="col">
            <h2>Basic Data</h2>
            <table class="grid">
                <tbody>
                    <tr>
                        <th>Basic UoM</th>
                        <td>
                            @if ($readonly)
                                <span class="cell-value">{{ $show($material?->basic_uom) }}</span>
                            @else
                                <select name="basic_uom">
                                    <option value="">Select…</option>
                                    @foreach (\App\Support\MaterialFormOptions::BASIC_UOMS as $uom)
                                        <option value="{{ $uom }}" @selected($value('basic_uom') === $uom)>{{ $uom }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>Net Weight</th>
                        <td>
                            @if ($readonly)
                                <span class="cell-value">{{ $show($material?->net_weight) }} KG</span>
                            @else
                                <div class="cell-with-suffix">
                                    <input type="number" step="0.001" min="0" name="net_weight" value="{{ $value('net_weight') }}">
                                    <span class="suffix">KG</span>
                                </div>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>Gross Weight</th>
                        <td>
                            @if ($readonly)
                                <span class="cell-value">{{ $show($material?->gross_weight) }} KG</span>
                            @else
                                <div class="cell-with-suffix">
                                    <input type="number" step="0.001" min="0" name="gross_weight" value="{{ $value('gross_weight') }}">
                                    <span class="suffix">KG</span>
                                </div>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>Unit</th>
                        <td><span class="cell-static">KG</span></td>
                    </tr>
                    <tr>
                        <th>Volume</th>
                        <td>
                            @if ($readonly)
                                <span class="cell-value">{{ $show($material?->volume) }} CCM</span>
                            @else
                                <div class="cell-with-suffix">
                                    <input type="number" step="0.001" min="0" name="volume" value="{{ $value('volume') }}">
                                    <span class="suffix">CCM</span>
                                </div>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>Unit</th>
                        <td><span class="cell-static">CCM</span></td>
                    </tr>
                    <tr>
                        <th>Size Dimension</th>
                        <td>
                            @if ($readonly)
                                <span class="cell-value">{{ $show($material?->size_dimension) }}</span>
                            @else
                                <input type="text" name="size_dimension" value="{{ $value('size_dimension') }}">
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>Selling Unit</th>
                        <td>
                            @if ($readonly)
                                <span class="cell-value">{{ $show($material?->selling_unit) }}</span>
                            @else
                                <input type="text" name="selling_unit" value="{{ $value('selling_unit') }}">
                            @endif
                        </td>
                    </tr>
                </tbody>
            </table>

            <h2>Initialize</h2>
            <table class="grid">
                <thead>
                    <tr>
                        <th>Vendor</th>
                        <th>Basic Buying Price</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            @if ($readonly)
                                <span class="cell-value">{{ $show($material?->vendorLabel()) }}</span>
                            @else
                                <select name="vendor">
                                    <option value="">Select…</option>
                                    @foreach (\App\Support\MaterialFormOptions::VENDORS as $key => $label)
                                        <option value="{{ $key }}" @selected($value('vendor') === $key)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </td>
                        <td>
                            @if ($readonly)
                                <span class="cell-value">{{ filled($material?->basic_buying_price) ? number_format((float) $material->basic_buying_price, 2) : '—' }}</span>
                            @else
                                <input type="number" step="0.01" min="0" name="basic_buying_price" value="{{ $value('basic_buying_price') }}">
                            @endif
                        </td>
                    </tr>
                    @unless ($readonly)
                        <tr>
                            <td colspan="2">
                                <label class="other-vendor-label" for="other_vendor">Other vendor name (if not listed)</label>
                                <input id="other_vendor" type="text" name="other_vendor" value="{{ $value('other_vendor') }}">
                            </td>
                        </tr>
                    @endunless
                </tbody>
            </table>

            <h2>Remarks</h2>
            @if ($readonly)
                <div class="remarks-box">{{ $show($material?->remarks) }}</div>
            @else
                <textarea name="remarks" rows="3" maxlength="2000">{{ $value('remarks') }}</textarea>
            @endif
        </section>

        <section class="col">
            <h2>Attributes</h2>
            <table class="grid">
                <tbody>
                    <tr>
                        <th>Brand</th>
                        <td>
                            @if ($readonly)
                                <span class="cell-value">{{ $show($material?->brand) }}</span>
                            @else
                                <input type="text" name="brand" value="{{ $value('brand') }}" placeholder="ISO Kin / Good Name / …">
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>SKU Grp</th>
                        <td>
                            @if ($readonly)
                                <span class="cell-value">{{ $show($material?->sku_group) }}</span>
                            @else
                                <input type="text" name="sku_group" value="{{ $value('sku_group') }}">
                            @endif
                        </td>
                    </tr>
                </tbody>
            </table>

            <h2>Material Type</h2>
            <table class="grid checkbox-grid">
                <thead>
                    <tr>
                        <th class="code">Code</th>
                        <th>Description</th>
                        <th class="tick"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach (\App\Support\MaterialFormOptions::MATERIAL_TYPES as $code => $label)
                        <tr class="{{ $checked('material_types', $code) ? 'selected' : '' }}">
                            <td class="code">{{ $code }}</td>
                            <td>{{ $label }}</td>
                            <td class="tick">
                                @if ($readonly)
                                    <span class="tick-ro {{ $checked('material_types', $code) ? 'on' : '' }}">{!! $checked('material_types', $code) ? '&#10003;' : '' !!}</span>
                                @else
                                    <input type="checkbox" name="material_types[]" value="{{ $code }}" @checked($checked('material_types', $code))>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p class="note">Check all that apply</p>

            <h2>Alternative Unit of Measurement</h2>
            <table class="grid alt-grid">
                <thead>
                    <tr>
                        <th>X</th>
                        <th>AuN</th>
                        <th>Y</th>
                        <th>BuN</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($alternativeRows as $index => $row)
                        <tr>
                            <td>
                                @if ($readonly)
                                    <span class="cell-value">{{ $show($row['x'] ?? null) }}</span>
                                @else
                                    <input type="number" step="0.001" min="0" name="alternative_uoms[{{ $index }}][x]" value="{{ $row['x'] ?? '' }}">
                                @endif
                            </td>
                            <td>
                                @if ($readonly)
                                    <span class="cell-value">{{ $show($row['aun'] ?? null) }}</span>
                                @else
                                    <input type="text" name="alternative_uoms[{{ $index }}][aun]" value="{{ $row['aun'] ?? '' }}">
                                @endif
                            </td>
                            <td>
                                @if ($readonly)
                                    <span class="cell-value">{{ $show($row['y'] ?? null) }}</span>
                                @else
                                    <input type="number" step="0.001" min="0" name="alternative_uoms[{{ $index }}][y]" value="{{ $row['y'] ?? '' }}">
                                @endif
                            </td>
                            <td>
                                @if ($readonly)
                                    <span class="cell-value">{{ $show($row['bun'] ?? null) }}</span>
                                @else
                                    <input type="text" name="alternative_uoms[{{ $index }}][bun]" value="{{ $row['bun'] ?? '' }}">
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p class="note">*AuN Alternative Unit · *BuN Basic Unit</p>

            <h2>Storage Location</h2>
            <table class="grid checkbox-grid">
                <thead>
                    <tr>
                        <th class="code">Code</th>
                        <th>Description</th>
                        <th class="tick"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach (\App\Support\MaterialFormOptions::STORAGE_LOCATIONS as $code => $label)
                        <tr class="{{ $checked('storage_locations', $code) ? 'selected' : '' }}">
                            <td class="code">{{ $code }}</td>
                            <td>{{ $label }}</td>
                            <td class="tick">
                                @if ($readonly)
                                    <span class="tick-ro {{ $checked('storage_locations', $code) ? 'on' : '' }}">{!! $checked('storage_locations', $code) ? '&#10003;' : '' !!}</span>
                                @else
                                    <input type="checkbox" name="storage_locations[]" value="{{ $code }}" @checked($checked('storage_locations', $code))>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    </div>

    <h2>Plant</h2>
    <table class="grid checkbox-grid plant-grid">
        <thead>
            <tr>
                <th>Plant</th>
                <th class="code">Code</th>
                <th class="tick"></th>
            </tr>
        </thead>
        <tbody>
            @foreach (\App\Support\MaterialFormOptions::PLANTS as $code => $label)
                <tr class="{{ $checked('plants', $code) ? 'selected' : '' }}">
                    <td>{{ $label }}</td>
                    <td class="code">{{ $code }}</td>
                    <td class="tick">
                        @if ($readonly)
                            <span class="tick-ro {{ $checked('plants', $code) ? 'on' : '' }}">{!! $checked('plants', $code) ? '&#10003;' : '' !!}</span>
                        @else
                            <input type="checkbox" name="plants[]" value="{{ $code }}" @checked($checked('plants', $code))>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
