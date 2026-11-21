import { registerMasterResourceTests, selectOption } from './master-resource';

registerMasterResourceTests({
  slug: 'project-types',
  label: 'Tipe Project',
  nameField: 'Nama Tipe Project',
  access: { 'super-admin': 'write', marketing: 'read', teknis: 'read' },
  codeIsAutomatic: true,
  fillCreate: async (page, name) => {
    await page.getByRole('textbox', { name: 'Nama Tipe Project' }).fill(name);
    // Alur Kerja (kolom category) wajib sejak paket Konstruksi (task konstruksi 00).
    await selectOption(page, 'Alur Kerja', 'Konsultan');
  },
});
