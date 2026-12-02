<x-app-layout>
    <div class="max-w-3xl mx-auto space-y-6">
        @include('hotel::partials.form-header', [
            'backUrl' => route('admin.hotel.sms-templates.index'),
            'title' => $template->event->label(),
            'intro' => __('hotel::hotel.sms_edit_intro'),
        ])

        <form method="POST" action="{{ route('admin.hotel.sms-templates.update', $template) }}" class="space-y-6"
              x-data="{
                  body: @js(old('body', $template->body)),
                  get unicode() { return /[^\n\r\x20-\x7E]/.test(this.body) },
                  get chars() { return [...this.body].length },
                  get parts() {
                      const [single, multi] = this.unicode ? [70, 67] : [160, 153];
                      return this.chars === 0 ? 0 : (this.chars <= single ? 1 : Math.ceil(this.chars / multi));
                  },
                  insert(name) { this.body += '{' + name + '}'; this.$refs.body.focus(); },
              }">
            @csrf
            @method('PUT')

            <div class="rounded-2xl bg-white border border-slate-200/80 p-6 shadow-xs space-y-4">
                <div>
                    <x-input-label for="body" :value="__('hotel::hotel.message')" />
                    <textarea id="body" name="body" rows="5" maxlength="1000" required x-ref="body" x-model="body"
                              class="w-full rounded-lg border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-2xs focus:border-brand-600 focus:outline-none focus:ring-4 focus:ring-brand-600/10"></textarea>
                    <p class="mt-1 text-2xs" :class="parts > 1 ? 'text-amber-600' : 'text-slate-400'">
                        <span x-text="chars"></span> {{ __('hotel::hotel.characters') }} · <span x-text="parts"></span> {{ __('hotel::hotel.sms_parts') }}
                        <span x-show="unicode">· Unicode ({{ __('hotel::hotel.unicode_help') }})</span>
                    </p>
                    <x-input-error :messages="$errors->get('body')" />
                </div>

                <div>
                    <span class="block text-2xs font-bold uppercase tracking-wider text-slate-400 mb-1.5">{{ __('hotel::hotel.placeholders') }}</span>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($template->event->placeholders() as $placeholder)
                            <button type="button" @click="insert(@js($placeholder))" class="px-2 py-1 rounded-md bg-slate-100 text-2xs font-mono text-slate-700 hover:bg-slate-200">{{ '{'.$placeholder.'}' }}</button>
                        @endforeach
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100">
                    @include('hotel::partials.toggle', ['name' => 'is_active', 'label' => __('hotel::hotel.send_this_sms'), 'checked' => old('is_active', $template->is_active)])
                </div>
            </div>

            @include('hotel::partials.form-actions', ['cancelUrl' => route('admin.hotel.sms-templates.index')])
        </form>
    </div>
</x-app-layout>
