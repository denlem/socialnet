# Start the SSH server
if [ "${ENABLE_BUILTIN_SSH}" = "1" ]
then
  #/etc/init.d/ssh restart
  sudo service ssh restart
fi

# Execute the CMD
exec "$@"