@foreach($children as $child)
    <li>
        <a href="#" onclick="editSetMenu(this)" data-id="{{$child->id}}" id="drop-{{$child->id}}" class="flex link-drop">
            <div class=""> {!! $child->icons !!} </div>
            <div class="ml-2"> 
                {{ $child->name }}
            </div>
        </a>
        @if($child->children->isNotEmpty())
            <ul class="dropdown-content dropdown-contents">
                @include('pages.portal.menu.submenu', ['children' => $child->children])
            </ul>
        @endif
    </li>
@endforeach
