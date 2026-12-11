export function normaliseDomain(value) {
  return String(value ?? '')
    .trim()
    .toLowerCase()
    .replace(/\.$/, '')
}

export function isValidDomainSearch(value) {
  const domain = normaliseDomain(value)

  if (!domain || domain.length > 253) {
    return false
  }

  return domain.split('.').every(label =>
    /^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/.test(label)
  )
}
