<label class="shop-admin-field">{{ $label }}
@if(($type??'text')==='textarea')<textarea name="{{ $name }}" rows="{{ $rows??4 }}">{{ old($name,$value??'') }}</textarea>
@elseif(($type??'text')==='select')<select name="{{ $name }}">@foreach($options as $key=>$text)<option value="{{ $key }}" @selected((string)old($name,$value??'')===(string)$key)>{{ $text }}</option>@endforeach</select>
@else<input type="{{ $type??'text' }}" name="{{ $name }}" value="{{ ($type??'text')==='password'?'':old($name,$value??'') }}" @if(($type??'text')==='password') autocomplete="new-password" @endif @if(isset($min)) min="{{ $min }}" @endif @if(isset($step)) step="{{ $step }}" @endif>
@endif</label>
