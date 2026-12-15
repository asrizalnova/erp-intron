<script>
    import { t } from '../../lib/i18n.js';
    let {
        value = '',
        options = [],
        placeholder = null,
        disabled = false,
        invalid = false,
        id = null,
        onchange = undefined,
        class: className = '',
    } = $props();

    const handleChange = (event) => onchange?.(event.currentTarget.value);
</script>

<select
    {id}
    {disabled}
    class="form-input-base pr-8 {invalid
        ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500/20'
        : ''} {className}"
    onchange={handleChange}
>
    {#if placeholder}
        <option value="" selected={value === '' || value === null || value === undefined}>{t(placeholder)}</option>
    {/if}

    {#each options as option (option.value)}
        <option value={option.value} selected={String(option.value) === String(value)}>
            {t(String(option.label))}
        </option>
    {/each}
</select>
