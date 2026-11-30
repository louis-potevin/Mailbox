-- Passwords that open the messages: the account's own, and application
-- passwords. Both lock the mail key (see agent/keys.go), which Dovecot needs
-- to read; this gives it to the session, and to nothing else.
local cipher = require "openssl.cipher"
local kdf = require "openssl.kdf"
local STATE = "/var/lib/mailbox/"
local N, R, P = 32768, 8, 1

local ALPHABET = "ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-_"
local VALUES = {}
for i = 1, #ALPHABET do VALUES[ALPHABET:byte(i)] = i - 1 end

local function decode(text)
  local out, bits, count = {}, 0, 0
  for i = 1, #text do
    local v = VALUES[text:byte(i)]
    if not v then return nil end
    bits = (bits << 6 | v) & 0xffffff
    count = count + 6
    if count >= 8 then
      count = count - 8
      out[#out + 1] = string.char(bits >> count & 0xff)
    end
  end
  return table.concat(out)
end

local function open_lock(salt, locked, password, slow)
  salt, locked = decode(salt), decode(locked)
  if not salt or not locked or #locked < 28 then return nil end
  local ok, derived
  if slow then
    ok, derived = pcall(kdf.derive, { type = "id-scrypt", pass = password, salt = salt, N = N, r = R, p = P, maxmem_bytes = 67108864, outlen = 32 })
  else
    ok, derived = pcall(kdf.derive, { type = "HKDF", md = "sha256", key = password, salt = salt, info = "mailbox mail key", outlen = 32 })
  end
  if not ok then return nil end
  local gcm = cipher.new("aes-256-gcm"):decrypt(derived, locked:sub(1, 12))
  gcm:setTag(locked:sub(-16))
  local opened, key = pcall(function() return gcm:final(locked:sub(13, -17)) end)
  if opened and key and #key == 64 then return key end
  return nil
end

-- The name becomes a path: only what an address can be.
local function valid(user)
  return user:match("^[a-z0-9][a-z0-9._+-]*@[a-z0-9.-]+$") and not user:find("..", 1, true)
end

local function lines(path)
  local file = io.open(path, "r")
  if not file then return function() end end
  local content = file:read("a")
  file:close()
  return content:gmatch("[^\n]+")
end

function auth_password_verify(req, pass)
  if not valid(req.user) then
    return dovecot.auth.PASSDB_RESULT_USER_UNKNOWN, "unknown"
  end
  -- Application passwords are shown in groups ("abcd-efgh").
  local secret = pass:gsub("[ %-]", "")
  local protocol = req.protocol or req.service or ""
  for line in lines(STATE .. "apps/" .. req.user) do
    local usage, hash, salt, locked = line:match("^%S+ (%S+) (%S+) (%S+) (%S+)$")
    if hash and (usage == "all" or usage == protocol) and req:password_verify(hash, secret) == 1 then
      local fields = {}
      if locked ~= "-" then
        local key = open_lock(salt, locked, secret, false)
        if not key then
          return dovecot.auth.PASSDB_RESULT_INTERNAL_FAILURE, "key"
        end
        fields.userdb_crypt_user_key_password = key
      end
      return dovecot.auth.PASSDB_RESULT_OK, fields
    end
  end
  -- The account's own password: opening the lock proves it.
  for line in lines(STATE .. "keys/" .. req.user) do
    local salt, locked = line:match("^main (%S+) (%S+)$")
    if salt then
      local key = open_lock(salt, locked, pass, true)
      if key then
        return dovecot.auth.PASSDB_RESULT_OK, { userdb_crypt_user_key_password = key }
      end
    end
  end
  return dovecot.auth.PASSDB_RESULT_USER_UNKNOWN, "no such password"
end
