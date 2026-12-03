
        {{-- <li class="breadcrumb-item"><a href="#" data-tw-toggle="modal" data-tw-target="#switch-lembaga"> {{ lembaga()->name }} </a></li> --}}
        <div id="switch-lembaga" class="modal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="intro-y box">
                        <div id="input" class="p-5">
                            <div class="flex flex-col sm:flex-row items-center pb-5">
                                <h2 class="font-medium text-base mr-auto">
                                  Beralih ke lembaga
                                </h2>
                            </div>
                            <form action="{{ route('switch-lembaga') }}" id="form-switch-lembaga" method="post">
                                @csrf
                                <div class="preview">
                                  <div class="">
                                      <label for="input-add-lembaga"></label>
                                      <select name="lembaga" class="form-control" id="input-add-lembaga">
                                        @foreach (lembaga('all') as $item)
                                            <option {{ (lembaga()->name == $item->name) ? 'selected' : ''}} value="{{ $item->id }}"> {{ $item->name }} </option>
                                        @endforeach
                                      </select>
                                  </div>
                                  <div class="mt-3">
                                      <button type="button" data-tw-dismiss="modal" class="btn btn-outline-secondary w-24 mr-1">Batal</button>
                                      <button type="submit" class="btn btn-add btn-custom-warning w-24"> Simpan </button>
                                  </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>