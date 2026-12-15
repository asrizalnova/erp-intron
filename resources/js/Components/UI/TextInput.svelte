<script>
    import { t } from '../../lib/i18n.js';
    import DateInput from './DateInput.svelte';
    let {
        value = '',
        type = 'text',
        placeholder = null,
        disabled = false,
        invalid = false,
        autocomplete = null,
        id = null,
        oninput = undefined,
        class: className = '',
    } = $props();

    const handleInput = (event) => oninput?.(event.currentTarget.value);
</script>

{#if type === 'date' || type === 'datetime-local'}
    <!-- Tanggal selalu tampil dd/mm/yyyy, tidak mengikuti locale browser. -->
    <DateInput {id} {type} {value} {placeholder} {disabled} {invalid} {oninput} class={className} />
{:else}
<input
    {id}
    {type}
    {value}
    placeholder={placeholder ? t(placeholder) : placeholder}
    {disabled}
    {autocomplete}
    class="form-input-base {invalid
        ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20'
        : ''} {className}"
    oninput={handleInput}
/>
{/if}
