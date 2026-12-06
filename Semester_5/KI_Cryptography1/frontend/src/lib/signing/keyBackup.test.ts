import { describe, expect, it } from 'vitest'
import { SIGNING_BACKUP_FORMAT } from '@/api'
import { generateSigningKey, unlockSigningKey } from './keyBackup'

const PASSPHRASE = 'frasa-rahasia-panjang'

describe('signing key backup', () => {
  it('round-trips a generated key through its backup file', async () => {
    const generated = await generateSigningKey(PASSPHRASE)
    const backup = JSON.parse(generated.backupJson)

    expect(backup).toMatchObject({
      format: SIGNING_BACKUP_FORMAT,
      kdf: 'PBKDF2-SHA256',
      iterations: 600_000,
      cipher: 'AES-256-GCM',
      public_key_spki_b64: generated.publicKeySpkiB64,
    })
    expect(generated.backupJson).not.toContain(generated.privateJwk.d)

    const unlocked = await unlockSigningKey(generated.backupJson, PASSPHRASE)
    expect(unlocked.publicKeySpkiB64).toBe(generated.publicKeySpkiB64)
    expect(unlocked.privateJwk.n).toBe(generated.privateJwk.n)
    expect(unlocked.privateJwk.d).toBe(generated.privateJwk.d)
  }, 30_000)

  it('rejects a passphrase shorter than 10 characters', async () => {
    await expect(generateSigningKey('pendek')).rejects.toThrow('minimal 10')
  })

  it('reports a wrong passphrase without returning a key', async () => {
    const { backupJson } = await generateSigningKey(PASSPHRASE)
    await expect(unlockSigningKey(backupJson, 'frasa-yang-salah')).rejects.toThrow(
      'Passphrase salah atau file backup rusak.',
    )
  }, 30_000)

  it('rejects malformed backup files', async () => {
    const { backupJson } = await generateSigningKey(PASSPHRASE)
    const backup = JSON.parse(backupJson)
    const broken = (patch: Record<string, unknown>) => JSON.stringify({ ...backup, ...patch })

    for (const candidate of [
      'bukan json',
      broken({ format: 'schematics-private-key-v1' }),
      broken({ iterations: 1000 }),
      broken({ cipher: 'AES-128-GCM' }),
      broken({ salt_b64: 'AAAA' }),
      broken({ nonce_b64: 42 }),
      broken({ ciphertext_b64: '***' }),
      broken({ public_key_spki_b64: undefined }),
    ]) {
      await expect(unlockSigningKey(candidate, PASSPHRASE)).rejects.toThrow(
        'File backup tidak valid.',
      )
    }
  }, 30_000)

  it('detects a modified ciphertext through the GCM tag', async () => {
    const { backupJson } = await generateSigningKey(PASSPHRASE)
    const backup = JSON.parse(backupJson)
    const first = backup.ciphertext_b64.startsWith('A') ? 'B' : 'A'
    const flipped = first + backup.ciphertext_b64.slice(1)
    await expect(
      unlockSigningKey(JSON.stringify({ ...backup, ciphertext_b64: flipped }), PASSPHRASE),
    ).rejects.toThrow('Passphrase salah atau file backup rusak.')
  }, 30_000)
})
