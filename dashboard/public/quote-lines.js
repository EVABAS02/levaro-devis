/*
 * Tableau des lignes d'un devis (description, quantité, unité, prix unitaire),
 * avec remise et TVA optionnelles. Partagé par new-project.html et edit-project.html.
 * Les totaux affichés ici sont indicatifs : le serveur recalcule tout à l'enregistrement.
 */
(function () {
  const TAX_RATE = 18;

  const STYLE = `
    .ql-row { display: grid; grid-template-columns: 84px minmax(0, 1.3fr) minmax(0, 1.3fr) 50px; gap: 4px 10px; align-items: start; margin-bottom: 14px; padding: 16px; border: 1px solid var(--border-subtle); border-radius: 22px; }
    .ql-row .form-group { margin: 0; }
    .ql-col-desc { grid-column: 1 / -1; }
    .ql-line-total { font-size: 0.8rem; color: var(--text-muted); text-align: right; min-height: 1.1em; }
    .ql-remove { background: #ffffff; border: 1px solid var(--border-subtle); color: var(--text-muted); border-radius: 50%; width: 50px; height: 50px; margin-top: 34px; cursor: pointer; font-size: 1.2rem; }
    .ql-remove:hover { color: #d32f2f; border-color: #d32f2f; }
    .ql-add { background: transparent; border: 1px dashed var(--border-subtle); color: var(--text-main); border-radius: 18px; padding: 12px 14px; cursor: pointer; font-family: inherit; font-size: 0.9rem; width: 100%; margin-bottom: 18px; }
    .ql-add:hover { border-color: var(--accent); }
    .ql-options { display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr); gap: 14px; margin-bottom: 8px; }
    .ql-discount { display: grid; grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr); gap: 8px; }
    .ql-tax { display: flex; align-items: center; gap: 10px; min-height: 50px; }
    .ql-tax input { width: auto; margin: 0; }
    .ql-summary { border: 1px solid var(--border-subtle); border-radius: 18px; padding: 14px 18px; margin-bottom: 8px; font-size: 0.92rem; }
    .ql-summary div { display: flex; justify-content: space-between; padding: 3px 0; color: var(--text-muted); }
    .ql-summary .ql-total { color: var(--text-main); font-weight: 700; font-size: 1.05rem; border-top: 1px solid var(--border-subtle); margin-top: 6px; padding-top: 10px; }
    .ql-disabled { opacity: 0.55; pointer-events: none; }
    @media (max-width: 520px) {
      .ql-row { grid-template-columns: 1fr 1fr; }
      .ql-options { grid-template-columns: 1fr; }
    }
  `;

  function el(tag, attrs, children) {
    const node = document.createElement(tag);
    Object.entries(attrs || {}).forEach(([key, value]) => {
      if (key === 'class') node.className = value;
      else if (key === 'text') node.textContent = value;
      else node.setAttribute(key, value);
    });
    (children || []).forEach((child) => node.appendChild(child));
    return node;
  }

  // Calcul en centimes entiers, dans le même ordre que le serveur :
  // sous-total, remise, TVA sur le montant remisé, total.
  function computeTotals(lines, discountType, discountValue, taxRate) {
    let subtotal = 0;
    lines.forEach((line) => { subtotal += Math.round(line.quantity * line.unit_price * 100); });

    let discount = 0;
    if (discountType === 'percent') discount = Math.round(subtotal * Math.min(discountValue, 100) / 100);
    else if (discountType === 'fixed') discount = Math.round(discountValue * 100);
    discount = Math.min(discount, subtotal);

    const taxable = subtotal - discount;
    const tax = Math.round(taxable * taxRate / 100);
    return { subtotal: subtotal / 100, discount: discount / 100, tax: tax / 100, total: (taxable + tax) / 100 };
  }

  function init(root, options) {
    const getCurrency = (options && options.getCurrency) || (() => 'XOF');

    if (!document.getElementById('ql-style')) {
      const style = el('style', { id: 'ql-style' });
      style.textContent = STYLE;
      document.head.appendChild(style);
    }

    const formatter = (currency) => (value) => `${new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 }).format(value)} ${currency}`;

    const rowsBox = el('div');
    const addButton = el('button', { type: 'button', class: 'ql-add', text: '+ Ajouter une ligne' });

    const discountType = el('select', { 'aria-label': 'Type de remise' }, [
      el('option', { value: '', text: 'Aucune' }),
      el('option', { value: 'percent', text: 'Pourcentage' }),
      el('option', { value: 'fixed', text: 'Montant fixe' }),
    ]);
    const discountValue = el('input', { type: 'number', min: '0', step: 'any', placeholder: '0', 'aria-label': 'Valeur de la remise' });
    discountValue.disabled = true;

    const taxBox = el('input', { type: 'checkbox', id: 'ql-tax-box' });
    const taxLabel = el('label', { for: 'ql-tax-box', text: `Ajouter la TVA (${TAX_RATE} %)` });

    const summary = el('div', { class: 'ql-summary' });

    root.replaceChildren(
      rowsBox, addButton,
      el('div', { class: 'ql-options' }, [
        el('div', { class: 'form-group' }, [el('label', { text: 'Remise' }), el('div', { class: 'ql-discount' }, [discountType, discountValue])]),
        el('div', { class: 'form-group' }, [el('label', { text: 'TVA' }), el('div', { class: 'ql-tax' }, [taxBox, taxLabel])]),
      ]),
      summary
    );

    function addRow(values) {
      const v = values || {};
      const description = el('input', { type: 'text', maxlength: '255', placeholder: 'Ex : Conception de la maquette', 'aria-label': 'Description' });
      const quantity = el('input', { type: 'number', min: '0', step: 'any', 'aria-label': 'Quantité' });
      // Unité libre : celui qui rédige écrit l'unité de son travail. Laissée vide, rien ne s'affiche sur le devis ni la facture.
      const unit = el('input', { type: 'text', maxlength: '20', placeholder: 'Ex : m², pièce', autocomplete: 'off', 'aria-label': 'Unité' });
      const price = el('input', { type: 'number', min: '0', step: 'any', placeholder: '0', 'aria-label': 'Prix unitaire' });
      const lineTotal = el('div', { class: 'ql-line-total' });
      const remove = el('button', { type: 'button', class: 'ql-remove', 'aria-label': 'Supprimer la ligne', text: '×' });

      description.value = v.description || '';
      quantity.value = v.quantity !== undefined ? v.quantity : 1;
      unit.value = v.unit || '';
      price.value = v.unit_price !== undefined ? v.unit_price : '';

      // Chaque champ est dans un .form-group, avec son libellé : la page applique ainsi à ces champs
      // le même style qu'aux autres champs du formulaire.
      const field = (labelText, input, extraClass) => el('div', { class: extraClass ? `form-group ${extraClass}` : 'form-group' }, [el('label', { text: labelText }), input]);
      const row = el('div', { class: 'ql-row' }, [
        field('Description', description, 'ql-col-desc'),
        field('Qté', quantity),
        field('Unité', unit),
        el('div', {}, [field('Prix unitaire', price), lineTotal]),
        remove,
      ]);
      row._fields = { description, quantity, unit, price, lineTotal };

      remove.addEventListener('click', () => {
        if (rowsBox.children.length > 1) { row.remove(); refresh(); }
      });
      rowsBox.appendChild(row);
    }

    // Lignes saisies, hors lignes entièrement vides. Lève une erreur claire si une ligne est incomplète.
    function readLines(strict) {
      const lines = [];
      Array.from(rowsBox.children).forEach((row, index) => {
        const f = row._fields;
        const description = f.description.value.trim();
        const hasPrice = f.price.value !== '';
        if (!description && !hasPrice) return;

        const quantity = parseFloat(f.quantity.value);
        const unitPrice = parseFloat(f.price.value);
        const valid = description && quantity > 0 && unitPrice >= 0;
        if (!valid) {
          if (strict) throw new Error(`Ligne ${index + 1} incomplète : description, quantité (supérieure à 0) et prix unitaire sont obligatoires.`);
          return;
        }
        lines.push({ description, quantity, unit: f.unit.value.trim() || null, unit_price: unitPrice });
      });
      return lines;
    }

    function settings() {
      const type = discountType.value || null;
      const value = parseFloat(discountValue.value) || 0;
      return { type: type && value > 0 ? type : null, value, rate: taxBox.checked ? TAX_RATE : 0 };
    }

    function refresh() {
      const money = formatter(getCurrency());
      Array.from(rowsBox.children).forEach((row) => {
        const f = row._fields;
        const q = parseFloat(f.quantity.value);
        const p = parseFloat(f.price.value);
        f.lineTotal.textContent = q > 0 && p >= 0 ? money(Math.round(q * p * 100) / 100) : '';
      });

      discountValue.disabled = !discountType.value;
      if (discountType.value === 'percent') discountValue.max = '100'; else discountValue.removeAttribute('max');

      const s = settings();
      const totals = computeTotals(readLines(false), s.type, s.value, s.rate);

      const line = (label, value, cls) => el('div', cls ? { class: cls } : {}, [el('span', { text: label }), el('span', { text: value })]);
      const rows = [line('Sous-total', money(totals.subtotal))];
      if (totals.discount > 0) rows.push(line('Remise', `- ${money(totals.discount)}`));
      if (totals.tax > 0) rows.push(line(`TVA (${TAX_RATE} %)`, money(totals.tax)));
      rows.push(line('Total', money(totals.total), 'ql-total'));
      summary.replaceChildren(...rows);
    }

    addButton.addEventListener('click', () => { addRow(); refresh(); rowsBox.lastChild._fields.description.focus(); });
    root.addEventListener('input', refresh);
    root.addEventListener('change', refresh);

    addRow();
    refresh();

    return {
      refresh,
      // Charge un devis existant. Sans lignes (ancien devis), on propose une ligne préremplie avec le montant.
      setQuote(quote, fallbackDescription) {
        rowsBox.replaceChildren();
        const items = quote.items || [];
        if (items.length) {
          items.forEach((item) => addRow({
            description: item.description, quantity: parseFloat(item.quantity), unit: item.unit, unit_price: parseFloat(item.unit_price),
          }));
          discountType.value = quote.discount_type || '';
          discountValue.value = quote.discount_type ? parseFloat(quote.discount_value) : '';
          taxBox.checked = parseFloat(quote.tax_rate) > 0;
        } else {
          addRow({ description: fallbackDescription || '', quantity: 1, unit_price: parseFloat(quote.amount) });
          discountType.value = '';
          discountValue.value = '';
          taxBox.checked = false;
        }
        refresh();
      },
      setDisabled(disabled) { root.classList.toggle('ql-disabled', disabled); },
      // Pour l'aperçu en direct : les lignes déjà valides, sans erreur pour celles qui sont encore en cours de saisie.
      // Renvoie null tant qu'aucune ligne n'est complète.
      getPreviewPayload() {
        const items = readLines(false);
        if (!items.length) return null;
        const s = settings();
        return { items, discount_type: s.type, discount_value: s.type ? s.value : null, tax_rate: s.rate };
      },
      // Charge utile pour l'API. Lève une erreur si aucune ligne valide ou si une ligne est incomplète.
      getPayload() {
        const items = readLines(true);
        if (!items.length) throw new Error('Ajoutez au moins une ligne au devis.');
        const s = settings();
        if (s.type === 'percent' && s.value > 100) throw new Error('La remise en pourcentage ne peut pas dépasser 100.');
        return { items, discount_type: s.type, discount_value: s.type ? s.value : null, tax_rate: s.rate };
      },
    };
  }

  window.QuoteLines = { init };
})();
