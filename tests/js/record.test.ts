import assert from 'node:assert/strict';
import { test } from 'node:test';
import {
    initialValues,
    parseSizes,
    payload,
    sizesText,
} from '../../resources/js/lib/record.ts';
import type { FormField } from '../../resources/js/types/shared.ts';

const field = (
    type: FormField['type'],
    more: Partial<FormField> = {},
): FormField => ({ type, label: type, ...more });
const FIELDS = {
    name: field('string'),
    amount: field('decimal'),
    is_active: field('boolean', { default: true }),
    rows: field('list', { fields: { amount: field('decimal') } }),
};

void test('Formular beginnt mit der Zeile, sonst mit der Vorgabe', () => {
    assert.deepEqual(initialValues(FIELDS, null), {
        name: '',
        amount: '',
        is_active: true,
        rows: [],
    });
    assert.deepEqual(
        initialValues(FIELDS, {
            name: 'A',
            amount: 0,
            is_active: false,
            rows: [{ amount: 2 }],
        }),
        {
            name: 'A',
            amount: '0',
            is_active: false,
            rows: [{ amount: '2' }],
        },
    );
});

void test('Komma und Tausenderzeichen kommen bei der API als Zahl an', () => {
    assert.deepEqual(
        payload(FIELDS, {
            name: ' A ',
            amount: '1’102,5',
            is_active: false,
            rows: [{ amount: '' }],
        }),
        {
            name: 'A',
            amount: '1102.5',
            is_active: false,
            rows: [{ amount: null }],
        },
    );
});

void test('Höchstzahlen als Text und zurück', () => {
    assert.equal(sizesText({ A: 25, B: 23 }), 'A: 25, B: 23');
    assert.deepEqual(parseSizes('A: 25, B:23, Unsinn, C: x'), { A: 25, B: 23 });
    assert.deepEqual(parseSizes(sizesText({ '': 25 })), { '': 25 });
});
