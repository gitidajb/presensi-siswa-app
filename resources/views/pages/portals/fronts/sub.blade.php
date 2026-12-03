@foreach($children as $child)
    <li>
        <a href="{{url($child->name)}}" class="top-menu">
            <div class="top-menu__icon"> {!! $child->icons !!} </div>
            <div class="top-menu__title"> 
                {{ $child->name }}
                @if($child->children->isNotEmpty())
                    <i data-lucide="chevron-down" class="top-menu__sub-icon"></i>
                @endif
            </div>
        </a>
        @if($child->children->isNotEmpty())
            <ul>
                @include('pages.portal.fronts.sub', ['children' => $child->children])
            </ul>
        @endif
    </li>
@endforeach