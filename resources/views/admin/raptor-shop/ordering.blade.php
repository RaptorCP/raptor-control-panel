<style>
.raptor-order-group{border:1px solid #4e426a;border-radius:10px;padding:12px;margin:12px 0}.raptor-order-group>summary{cursor:pointer;font-weight:600;color:#ffd0a6;padding:8px}.raptor-order-row{display:flex;align-items:center;gap:12px;padding:8px 0;border-bottom:1px solid #38455e}.raptor-order-row>a,.raptor-order-row>span:first-child{flex:1;min-width:0}.raptor-order-position{width:85px;background:#101a2d;color:#edf0fb;border:1px solid #50607a;border-radius:6px;padding:8px}.raptor-order-muted{color:#b7c4dc;font-size:13px}

.raptor-order-group.raptor-visible{border-color:#4ade80}.raptor-order-group.raptor-hidden{border-color:#fb7185}.raptor-order-group.raptor-visible>summary,.raptor-order-row>a.raptor-visible{color:#4ade80!important}.raptor-order-group.raptor-hidden>summary,.raptor-order-row>a.raptor-hidden{color:#fb7185!important}
</style>
<p class="shop-admin-muted">Categories and plans are automatically sorted alphabetically in the admin and public shop. Click a plan name to edit it or change its category. Prices and visibility are unchanged.</p>
@foreach($categories as $category)
@php($categoryPlans=$records->where('category_id',$category->id))
<details class="raptor-order-group {{ $category->visible ? 'raptor-visible' : 'raptor-hidden' }}" @if(isset($edit) && (int)$edit->category_id===(int)$category->id) open @endif>
<summary>{{ $category->name }} <span class="raptor-order-muted">({{ $categoryPlans->count() }} plans{{ $category->visible?' · visible':' · category hidden' }})</span></summary>
@forelse($categoryPlans as $record)
<div class="raptor-order-row"><a class="{{ ($category->visible && $record->visible) ? 'raptor-visible' : 'raptor-hidden' }}" href="/admin/raptor/shop/products?edit={{ $record->id }}#raptor-plan-editor">{{ $record->name }}{{ !$record->visible?' (hidden)':(!$category->visible?' (category hidden)':' (visible)') }}</a></div>
@empty<p>No plans in this category.</p>@endforelse
</details>
@endforeach
<p><a class="btn btn-default" href="/admin/raptor/shop/products#raptor-plan-editor">+ New plan</a></p>
