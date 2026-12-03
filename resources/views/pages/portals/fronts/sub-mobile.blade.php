@foreach($children as $child)
    <li>
        <a href="{{$child->name}}" class="menu">
            <div class="menu__icon"> {!! $child->icons !!} </div>
            <div class="menu__title"> 
                {{ $child->name }}
                @if($child->children->isNotEmpty())
                    <i data-lucide="chevron-down" class="top-menu__sub-icon"></i>
                @endif
            </div>
        </a>
        @if($child->children->isNotEmpty())
            <ul>
                @include('pages.portal.fronts.sub-mobile', ['children' => $child->children])
            </ul>
        @endif
    </li>
@endforeach
