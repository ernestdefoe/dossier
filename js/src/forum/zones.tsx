import app from 'flarum/forum/app';
import { extend } from 'flarum/common/extend';
import Icon from 'flarum/common/components/Icon';
import type ItemList from 'flarum/common/utils/ItemList';
import type Mithril from 'mithril';
import { t } from './util';

interface ShownField {
  key: string;
  type: string;
  name: string;
  icon: string | null;
  display: string | string[];
}

interface SignupField {
  key: string;
  type: string;
  name: string;
  help: string | null;
  config: Record<string, any>;
  required: boolean;
}

const text = (display: string | string[]) => (Array.isArray(display) ? display.join(', ') : display);

/**
 * The custom fields outside the dossier: beside a member's name on their posts (at most 2), on their card
 * (at most 4) and on the sign-up form. Every answer here was chosen and gated by the server; this only draws it.
 */
export default function zones() {
  // The post header: small chips after the name, the first one only on a phone.
  extend('flarum/forum/components/CommentPost', 'headerItems', function (this: any, items: ItemList<Mithril.Children>) {
    const shown: ShownField[] = this.attrs.post.user()?.attribute?.('dossierPost') || [];
    if (!shown.length) return;

    items.add(
      'dossier',
      <ul className="DossierPostFields">
        {shown.map((field) => (
          <li className={`DossierPostField DossierPostField--${field.type}`} title={field.name}>
            {field.icon ? <Icon name={field.icon} /> : null}
            <span className="visually-hidden">{field.name}: </span>
            {text(field.display)}
          </li>
        ))}
      </ul>,
      90
    );
  });

  // The card: one line per field, with its name.
  extend('flarum/forum/components/UserCard', 'infoItems', function (this: any, items: ItemList<Mithril.Children>) {
    const shown: ShownField[] = this.attrs.user?.attribute?.('dossierCard') || [];

    shown.forEach((field, index) =>
      items.add(
        `dossierField-${field.key}`,
        <span className="UserCard-dossierField">
          {field.icon ? <Icon name={field.icon} /> : null}
          <span className="UserCard-dossierFieldName">{field.name}</span> {text(field.display)}
        </span>,
        -10 - index
      )
    );
  });

  // The sign-up form: the fields the admin asks for, checked again by the server before the account exists.
  extend('flarum/forum/components/SignUpModal', 'oninit', function (this: any) {
    this.dossierAnswers = {};
  });

  extend('flarum/forum/components/SignUpModal', 'fields', function (this: any, items: ItemList<Mithril.Children>) {
    const fields: SignupField[] = app.forum.attribute('dossierSignupFields') || [];
    const answers = this.dossierAnswers;

    fields.forEach((field, index) => {
      const id = `dossier-signup-${field.key}`;
      const c = field.config || {};
      const set = (value: unknown) => (answers[field.key] = value);
      const value = answers[field.key];
      let control: Mithril.Children;

      switch (field.type) {
        case 'dropdown':
          control = (
            <span className="Select">
              <select
                id={id}
                className="Select-input FormControl"
                required={field.required}
                value={value ?? ''}
                onchange={(e: Event) => set((e.target as HTMLSelectElement).value)}
              >
                <option value="">{t('fields.none_picked')}</option>
                {(c.options || []).map((option: { key: string; label: string }) => (
                  <option value={option.key}>{option.label}</option>
                ))}
              </select>
              <i aria-hidden="true" className="icon fas fa-sort Select-caret" />
            </span>
          );
          break;
        case 'multi':
          control = (
            <div className="DossierSignup-choices" role="group" aria-label={field.name}>
              {(c.options || []).map((option: { key: string; label: string }) => {
                const on = (value || []).includes(option.key);
                return (
                  <label className="checkbox">
                    <input
                      type="checkbox"
                      checked={on}
                      onchange={() => set(on ? value.filter((k: string) => k !== option.key) : [...(value || []), option.key])}
                    />
                    {option.label}
                  </label>
                );
              })}
            </div>
          );
          break;
        case 'checkbox':
          control = (
            <label className="checkbox">
              <input id={id} type="checkbox" checked={!!value} onchange={(e: Event) => set((e.target as HTMLInputElement).checked)} />
              {c.label || field.name}
            </label>
          );
          break;
        case 'textarea':
          control = (
            <textarea
              id={id}
              className="FormControl"
              rows={3}
              maxlength={c.max || 1000}
              required={field.required}
              value={value ?? ''}
              oninput={(e: InputEvent) => set((e.target as HTMLTextAreaElement).value)}
            />
          );
          break;
        default:
          control = (
            <input
              id={id}
              className="FormControl"
              type={{ number: 'number', date: c.month ? 'month' : 'date', url: 'url' }[field.type as 'number' | 'date' | 'url'] || 'text'}
              required={field.required}
              maxlength={field.type === 'text' ? c.max || 100 : undefined}
              pattern={field.type === 'text' && c.pattern ? c.pattern : undefined}
              title={c.patternMessage || undefined}
              placeholder={c.placeholder || ''}
              value={value ?? ''}
              oninput={(e: InputEvent) => set((e.target as HTMLInputElement).value)}
            />
          );
      }

      items.add(
        `dossier-${field.key}`,
        <div className="Form-group DossierSignup-field">
          <label className="label" for={['multi', 'checkbox'].includes(field.type) ? undefined : id}>
            {field.name}
            {field.required ? '' : ` ${t('fields.optional')}`}
          </label>
          {control}
          {field.help ? <p className="helpText">{field.help}</p> : null}
        </div>,
        // After the password, before the submit button.
        5 - index / 100
      );
    });
  });

  extend('flarum/forum/components/SignUpModal', 'submitData', function (this: any, data: Record<string, unknown>) {
    const answers = Object.fromEntries(
      Object.entries(this.dossierAnswers || {}).filter(([, v]) => v !== '' && v !== false && !(Array.isArray(v) && !v.length))
    );
    if (Object.keys(answers).length) data.dossierFields = answers;
  });
}
