package com.ratco.checkin.Adapters;

import com.ratco.checkin.Classes.Audit;
import android.annotation.SuppressLint;
import android.app.Activity;
import android.app.AlertDialog;
import android.app.Dialog;
import android.content.Context;
import android.content.Intent;
import android.graphics.Color;
import android.util.Log;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.ArrayAdapter;
import android.widget.Button;
import android.widget.ImageView;
import android.widget.Spinner;
import android.widget.TextView;
import android.widget.Toast;
import androidx.annotation.NonNull;
import androidx.recyclerview.widget.RecyclerView;
import com.google.firebase.database.DatabaseReference;
import com.ratco.checkin.Activities.IRManagerActivity;
import com.ratco.checkin.Activities.RoomManager;
import com.ratco.checkin.Activities.Rooms;
import com.ratco.checkin.App;
import com.ratco.checkin.Classes.IRManager;
import com.ratco.checkin.Classes.Room;
import com.ratco.checkin.Dialogs.ControlDialog;
import com.ratco.checkin.Dialogs.IRACControlDialog;
import com.ratco.checkin.Dialogs.LockControlDialog;
import com.ratco.checkin.Dialogs.MessageDialog;
import com.ratco.checkin.Interfaces.SendOrderCallback;
import com.thingclips.smart.home.sdk.ThingHomeSdk;
import com.thingclips.smart.home.sdk.bean.scene.dev.TaskListBean;
import com.thingclips.smart.home.sdk.callback.IThingResultCallback;
import com.thingclips.smart.sdk.api.IDevListener;
import com.thingclips.smart.sdk.api.IResultCallback;
import com.thingclips.smart.sdk.api.IThingDevice;
import com.thingclips.smart.sdk.bean.DeviceBean;
import com.ratco.checkin.R;
import java.util.List;
import java.util.Objects;

public class Device_Adapter extends RecyclerView.Adapter<Device_Adapter.Holder> {

    List<DeviceBean> list;
    Device_Adapter adapter;

    public Device_Adapter(List<DeviceBean> list) {
        this.list = list;
        adapter = this;
    }

    @NonNull
    @Override
    public Holder onCreateViewHolder(@NonNull ViewGroup parent, int viewType) {
        View row = LayoutInflater.from(parent.getContext()).inflate(R.layout.device_unit,parent ,false);
        return new Holder(row);
    }

    @Override
    public void onBindViewHolder(@NonNull Holder holder, @SuppressLint("RecyclerView") int position) {
        DeviceBean device = list.get(position);
        Context context = holder.itemView.getContext();
        device.setBv("");
        final boolean[] Online = {device.getIsOnline()};
        holder.name.setText(device.getName());
        if (Online[0]) {
            holder.online.setImageResource(R.drawable.dot_ready);
        }
        else {
            holder.online.setImageResource(R.drawable.dot_urgent);
        }
        // the last state of each data point of the device; every change goes to the log of the session too
        com.ratco.checkin.Classes.DeviceEvents.watch(device);
        holder.order.setText(com.ratco.checkin.Classes.DeviceEvents.summary(device.getDevId()));
        if (holder.cardListener != null) {
            com.ratco.checkin.Classes.DeviceEvents.unsubscribeCard(holder.cardDevId, holder.cardListener);
        }
        holder.cardDevId = device.getDevId();
        holder.cardListener = () -> {
            holder.order.setText(com.ratco.checkin.Classes.DeviceEvents.summary(device.getDevId()));
            Online[0] = com.ratco.checkin.Classes.DeviceEvents.isOnline(device.getDevId(), Online[0]);
            holder.online.setImageResource(Online[0] ? R.drawable.dot_ready : R.drawable.dot_urgent);
        };
        com.ratco.checkin.Classes.DeviceEvents.subscribeCard(device.getDevId(), holder.cardListener);
        holder.itemView.setOnLongClickListener(view -> {

            String DeviceName = list.get(position).getName();
            view.setBackgroundColor(Color.LTGRAY);
            Dialog d = new Dialog(context);
            d.setContentView(R.layout.rename_device_dialog);
            Spinner s = d.findViewById(R.id.devicerenamespinner);
            Spinner rr = d.findViewById(R.id.roomsspinner);
            // the kind of the device and its number, as the installer app names them (101Switch3); the numbers that other devices of the room use are not offered
            final List<String> Types = com.ratco.checkin.Classes.DeviceNames.TYPES;
            final Spinner numberSpinner = d.findViewById(R.id.devicenumberspinner);
            final TextView numberLabel = d.findViewById(R.id.devicenumberlabel);
            String[] the_rooms = new String[Rooms.ROOMS.size()];
            Room Room = null ;
            String devicePrefix = Room.prefixOfDevice(list.get(position).getName());
            for (int i = 0; i < Rooms.ROOMS.size(); i++) {
                if (!devicePrefix.isEmpty() && devicePrefix.equals(Rooms.ROOMS.get(i).namePrefix())) {
                    Room = Rooms.ROOMS.get(i);
                }
                the_rooms[i] = Rooms.ROOMS.get(i).namePrefix();
            }
            ArrayAdapter<String> a = new ArrayAdapter<>(context, R.layout.spinners_item, Types);
            ArrayAdapter<String> r = new ArrayAdapter<>(context, R.layout.spinners_item, the_rooms);
            s.setAdapter(a);
            rr.setAdapter(r);
            // what the device is now: its room, its kind and its number
            int nowType = 0;
            int nowNumber = 1;
            for (int i = 0; i < the_rooms.length; i++) {
                if (the_rooms[i].equals(devicePrefix)) {
                    rr.setSelection(i);
                }
            }
            for (int i = 0; i < Types.size(); i++) {
                for (int n = 1; n <= com.ratco.checkin.Classes.DeviceNames.MAX_NUMBER; n++) {
                    if (com.ratco.checkin.Classes.DeviceNames.fullName(devicePrefix, Types.get(i), n).equals(DeviceName)) {
                        nowType = i;
                        nowNumber = n;
                    }
                }
            }
            s.setSelection(nowType);
            final int[] wantedNumber = {nowNumber};
            final Runnable fillNumbers = () -> {
                String prefix = rr.getSelectedItem() == null ? "" : rr.getSelectedItem().toString();
                String type = Types.get(s.getSelectedItemPosition());
                List<String> taken = new java.util.ArrayList<>();
                for (DeviceBean other : App.Devices) {
                    if (other.getName() != null && !other.getDevId().equals(device.getDevId())) {
                        taken.add(other.getName());
                    }
                }
                List<Integer> free = com.ratco.checkin.Classes.DeviceNames.freeNumbers(prefix, type, taken);
                numberSpinner.setAdapter(new ArrayAdapter<>(context, R.layout.spinners_item, free));
                int visible = com.ratco.checkin.Classes.DeviceNames.hasNumber(type) ? View.VISIBLE : View.GONE;
                numberSpinner.setVisibility(visible);
                numberLabel.setVisibility(visible);
                if (free.contains(wantedNumber[0])) {
                    numberSpinner.setSelection(free.indexOf(wantedNumber[0]));
                }
            };
            android.widget.AdapterView.OnItemSelectedListener changed = new android.widget.AdapterView.OnItemSelectedListener() {
                @Override
                public void onItemSelected(android.widget.AdapterView<?> parent, View v, int position, long id) {
                    fillNumbers.run();
                }

                @Override
                public void onNothingSelected(android.widget.AdapterView<?> parent) {
                }
            };
            rr.setOnItemSelectedListener(changed);
            s.setOnItemSelectedListener(changed);
            fillNumbers.run();
            TextView title = d.findViewById(R.id.RenameDialog_title);
            title.setText(String.format("Modify %s Device %s", device.getName(), device.getIsOnline().toString()));
            Button cancel = d.findViewById(R.id.cancel_diallog);
            Button rename = d.findViewById(R.id.DoTheRename);
            Button delete = d.findViewById(R.id.deleteDevice);
            Button getData = d.findViewById(R.id.button52);

            cancel.setOnClickListener(v -> d.dismiss());

            rename.setOnClickListener(v -> {
                if (numberSpinner.getSelectedItem() == null) {
                    Toast.makeText(context, "No free number for this kind in this room", Toast.LENGTH_LONG).show();
                    return;
                }
                final String newName = com.ratco.checkin.Classes.DeviceNames.fullName(rr.getSelectedItem().toString(), Types.get(s.getSelectedItemPosition()), (Integer) numberSpinner.getSelectedItem());
                IThingDevice Device = ThingHomeSdk.newDeviceInstance(device.getDevId());
                Device.renameDevice(newName, new IResultCallback() {
                    @Override
                    public void onError(String code, String error) {
                        Toast.makeText(context, "Error. " + error, Toast.LENGTH_LONG).show();
                    }

                    @Override
                    public void onSuccess() {
                        if (context.getClass().getName().equals("com.example.mobilecheckdevice.RoomManager")) {
                            RoomManager.resetRoomDevices((Activity) context);
                        }
                        device.setName(newName);
                        adapter.notifyItemChanged(position);
                        Toast.makeText(context, "Device Renamed .", Toast.LENGTH_LONG).show();
                        d.dismiss();
                    }
                });
            });

            Room finalRoom = Room;
            delete.setOnClickListener(v -> {
                if (device.getCategoryCode().equals("sub_qt")) {
                    IRManager manager = new IRManager();
                    IRManager.remoteDevice = device;
                    AlertDialog.Builder b = new AlertDialog.Builder(context);
                    b.setTitle("Delete Remote Device")
                            .setMessage("delete "+device.name+"?")
                            .setPositiveButton("yes", (dialog,i)-> manager.deleteRemote(IRManager.remoteDevice, context, new SendOrderCallback() {
                                @Override
                                public void onSuccess(String result) {
                                    list.remove(device);
                                    App.Devices.remove(device);
                                    adapter.notifyItemRemoved(position);
                                }

                                @Override
                                public void onFailed(String error) {
                                    new MessageDialog(error,"Error",context);
                                }
                            }))
                            .setNegativeButton("no",(dialog,i)-> dialog.dismiss()).create().show();
                }
                else {
                    IThingDevice Device = ThingHomeSdk.newDeviceInstance(device.getDevId());
                    Device.removeDevice(new IResultCallback() {
                        @Override
                        public void onError(String code, String error) {
                            Toast.makeText(context, "Error. " + error, Toast.LENGTH_LONG).show();
                        }

                        @Override
                        public void onSuccess() {
                            Audit.report("device.remove", DeviceName, "device_id", device.getDevId());
                            try {
                                if (finalRoom != null) {
                                    finalRoom.setRoomDeviceByName(DeviceName,null);
                                }
                                if (context.getClass().getName().equals("com.example.mobilecheckdevice.RoomManager")) {
                                    RoomManager.RoomDevices.remove(device);
                                    RoomManager.resetRoomDevices((Activity) context);
                                }
                                else {
                                    Rooms.Devices.remove(device);
                                }
                                Toast.makeText(context, "Device Deleted .", Toast.LENGTH_LONG).show();
                                d.dismiss();
                            }
                            catch(Exception e) {
                                new MessageDialog(e.getMessage(),e.getMessage(),context);
                            }
                        }
                    });
                }
            });

            getData.setOnClickListener(v->{
                com.ratco.checkin.Classes.Room rrr = null;
                if (holder.itemView.getContext().getClass().getName().equals("com.ratco.checkin.Activities.RoomManager")) {
                    rrr = RoomManager.Room;
                }
                else {
                    rrr = App.getDeviceRoom(device);
                }
                DatabaseReference deviceRef = Rooms.DevicesDataRef.child(rrr.namePrefix()).child(device.getName());
                ThingHomeSdk.getSceneManagerInstance().getDeviceConditionOperationList(device.devId, new IThingResultCallback<>() {
                    @Override
                    public void onSuccess(List<TaskListBean> result) {
                        deviceRef.child("id").setValue(device.devId);
                        Audit.report("device.sync", device.name, "device_id", device.devId);
                        for (TaskListBean tb : result) {
                            Log.d("deviceInfo", device.name + " " + tb.getName() + " " + tb.getDpId() + " " + tb.getType() + " " + tb.getTasks().size());
                            Object[] values = tb.getTasks().values().toArray();
                            Object[] keys = tb.getTasks().keySet().toArray();
                            deviceRef.child(String.valueOf(tb.getDpId())).child("name").setValue(tb.getName());
                            deviceRef.child(String.valueOf(tb.getDpId())).child("type").setValue(tb.getType());
                            switch (tb.getType()) {
                                case "bool":
                                    String falseName = null;
                                    String trueName = null;
                                    for (int i = 0; i < tb.getTasks().size(); i++) {
                                        if (keys[i].toString().equals("true")) {
                                            trueName = values[i].toString();
                                        } else {
                                            falseName = values[i].toString();
                                        }
                                        Log.d("deviceInfo", device.name + " " + "    - value " + values[i].toString() + " , key " + keys[i].toString());
                                    }
                                    deviceRef.child(String.valueOf(tb.getDpId())).child("data").child("true").setValue(trueName);
                                    deviceRef.child(String.valueOf(tb.getDpId())).child("data").child("false").setValue(falseName);
                                    break;
                                case "value":
                                    deviceRef.child(String.valueOf(tb.getDpId())).child("data").child("max").setValue(tb.getValueSchemaBean().max);
                                    deviceRef.child(String.valueOf(tb.getDpId())).child("data").child("min").setValue(tb.getValueSchemaBean().min);
                                    deviceRef.child(String.valueOf(tb.getDpId())).child("data").child("step").setValue(tb.getValueSchemaBean().step);
                                    deviceRef.child(String.valueOf(tb.getDpId())).child("data").child("unit").setValue(tb.getValueSchemaBean().unit);
                                    break;
                                case "enum":
                                    for (int i = 0; i < keys.length; i++) {
                                        deviceRef.child(String.valueOf(tb.getDpId())).child("data").child(String.valueOf(i)).child("key").setValue(keys[i].toString());
                                        deviceRef.child(String.valueOf(tb.getDpId())).child("data").child(String.valueOf(i)).child("value").setValue(values[i].toString());
                                    }
                                    break;
                            }
                        }
                    }

                    @Override
                    public void onError(String errorCode, String errorMessage) {

                    }
                });
            });
            d.show();
            d.setOnDismissListener(dialog -> view.setBackgroundResource(R.drawable.button_trans));
            return false;
        });
        holder.itemView.setOnClickListener(view->{
            Log.d("SelectedDeviceInfo","name: "+device.getName()+" catCode: "+device.getCategoryCode()+" category: "+device.getDeviceCategory()+" id "+device.devId+" dps "+device.dps.toString());
            if (Online[0]) {
                if (device.getCategoryCode().contains("hotelms_4z")) {
                    new LockControlDialog(context,device).show();
                }
                else if (device.getCategoryCode().contains("wnykq_1w2b5i17i_1") || device.getCategoryCode().contains("wf_wnykq") ) {
                    Intent intent = new Intent(context, IRManagerActivity.class);
                    IRManager.irDevice = device;
                    context.startActivity(intent);
                }
                else if (device.getCategoryCode().contains("sub_qt") || device.getCategoryCode().contains("inf_qt")) {
                    IRManager.remoteDevice = device;
                    new IRACControlDialog(context,device);
                }
                else {
                    Log.d("SelectedDeviceInfo","control dialog");
                    new ControlDialog(context, device);
                }
            }
            else {
                Toast.makeText(context,"offline",Toast.LENGTH_SHORT).show();
                holder.online.setImageResource(R.drawable.dot_urgent);
            }
        });
    }

    @Override
    public int getItemCount() {
        return list.size();
    }

    @Override
    public void onViewRecycled(@NonNull Holder holder) {
        if (holder.cardListener != null) {
            com.ratco.checkin.Classes.DeviceEvents.unsubscribeCard(holder.cardDevId, holder.cardListener);
            holder.cardListener = null;
        }
        super.onViewRecycled(holder);
    }

    public static class Holder extends RecyclerView.ViewHolder {
        String cardDevId;
        com.ratco.checkin.Classes.DeviceEvents.Listener cardListener;
        TextView name,order;
        ImageView online;
        public Holder(@NonNull View itemView) {
            super(itemView);
            name = itemView.findViewById(R.id.deviceUnit_deviceName);
            order = itemView.findViewById(R.id.order);
            online = itemView.findViewById(R.id.deviceUnit_net);
        }
    }

    static String getRoomNumberFromDeviceName(DeviceBean d) {
        String n = "";
        if (d.getName().contains("Z")) {
            n = d.getName().split("Z")[0];
        }
        else if (d.getName().contains("P")) {
            n = d.getName().split("P")[0];
        }
        else if (d.getName().contains("M")) {
            n = d.getName().split("M")[0];
        }
        else if (d.getName().contains("D")) {
            n = d.getName().split("D")[0];
        }
        else if (d.getName().contains("S")) {
            n = d.getName().split("S")[0];
        }
        else if (d.getName().contains("A")) {
            n = d.getName().split("A")[0];
        }
        else if (d.getName().contains("C")) {
            n = d.getName().split("C")[0];
        }
        else if (d.getName().contains("L")) {
            n = d.getName().split("L")[0];
        }
        else if (d.getName().contains("I")) {
            n = d.getName().split("L")[0];
        }
        return n;
    }
}
