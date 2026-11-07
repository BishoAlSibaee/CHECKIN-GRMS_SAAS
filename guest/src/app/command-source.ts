import firebase from 'firebase/compat/app';
import 'firebase/compat/database';

// Every command to a device is written in <hotel>/Devices/<room>/<device>/<what>. Just before it, the app says who it is in <hotel>/Devices/<room>/<device>/by,
// so the control device can keep the source of the command in its log. It is done once, here, for every write of the application.
export function installCommandSource(source: () => string) {
  const proto: any = (firebase.database as any).Reference.prototype
  if (proto.__commandSource) {
    return
  }
  const original = proto.set
  proto.set = function (value: any, onComplete?: any) {
    try {
      const m = /\/Devices\/([^\/]+)\/([^\/]+)\/([^\/]+)$/.exec(this.toString())
      if (m && m[3] !== 'by' && this.parent) {
        original.call(this.parent.child('by'), { src: source(), at: firebase.database.ServerValue.TIMESTAMP })
      }
    }
    catch (e) {
    }
    return original.call(this, value, onComplete)
  }
  proto.__commandSource = true
}
