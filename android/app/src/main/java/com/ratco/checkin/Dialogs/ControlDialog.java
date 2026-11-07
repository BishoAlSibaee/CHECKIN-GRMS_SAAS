package com.ratco.checkin.Dialogs;

import android.app.Dialog;
import android.content.Context;
import android.text.InputType;
import android.util.Log;
import android.view.ViewGroup;
import android.widget.Button;
import android.widget.EditText;
import android.widget.ImageView;
import android.widget.LinearLayout;
import android.widget.TextView;
import android.widget.Toast;
import com.ratco.checkin.R;
import com.thingclips.smart.home.sdk.ThingHomeSdk;
import com.thingclips.smart.home.sdk.bean.scene.dev.TaskListBean;
import com.thingclips.smart.home.sdk.callback.IThingResultCallback;
import com.thingclips.smart.sdk.api.IDeviceListener;
import com.thingclips.smart.sdk.api.IResultCallback;
import com.thingclips.smart.sdk.bean.DeviceBean;

import java.text.MessageFormat;
import java.util.ArrayList;
import java.util.List;
import java.util.Map;
import java.util.Objects;

public class ControlDialog {
    Context c;
    Dialog D;
    DeviceBean device;
    ImageView online;
    LinearLayout content;
    List<TaskListBean> tasks;
    List<ControlDialogHelper> helpers;
    IDeviceListener listener;


    public ControlDialog(Context c, DeviceBean device) {
        this.c = c;
        this.device = device;
        D = new Dialog(c);
        D.setContentView(R.layout.control_dialog);
        TextView name = D.findViewById(R.id.textView73);
        online = D.findViewById(R.id.imageView10);
        content = D.findViewById(R.id.contentLayout);
        if (this.device.getIsOnline()) {
            online.setImageResource(android.R.drawable.presence_online);
        }
        else {
            online.setImageResource(android.R.drawable.ic_notification_overlay);
        }
        helpers = new ArrayList<>();
        name.setText(this.device.getName());
        setLayout();
        setListener();
        D.create();
        D.show();
        D.setOnDismissListener(dialogInterface -> ThingHomeSdk.newDeviceInstance(device.devId).unRegisterDevListener());
    }

    void setLayout() {
        Log.d("deviceDps",device.getDps().toString());
        ThingHomeSdk.getSceneManagerInstance().getDeviceTaskOperationList(device.devId, new IThingResultCallback<List<TaskListBean>>() {
            @Override
            public void onSuccess(List<TaskListBean> result) {
                Log.d("deviceDps",result.size()+" ");
                tasks = result;
                for (TaskListBean tb : result) {
                    ControlDialogHelper h = new ControlDialogHelper(tb);
                    helpers.add(h);
                    LinearLayout sectionLayout = new LinearLayout(c);
                    sectionLayout.setPadding(20,20,20,20);
                    sectionLayout.setBackgroundResource(R.drawable.dialog_section);
                    LinearLayout.LayoutParams params = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT);
                    params.setMargins(0,10,0,0);
                    sectionLayout.setLayoutParams(params);
                    sectionLayout.setOrientation(LinearLayout.VERTICAL);
                    if (tb.getType().equals("enum")) {
                        List<Button> buttons = new ArrayList<>();
                        Object[] values = tb.getTasks().values().toArray();
                        Object[] keys = tb.getTasks().keySet().toArray();
                        TextView t = new TextView(c);
                        t.setText(tb.getName());
                        t.setTextColor(c.getResources().getColor(R.color.black,null));
                        sectionLayout.addView(t);
                        LinearLayout buttonsLayout = new LinearLayout(c);
                        buttonsLayout.setPadding(5,5,5,5);
                        for (int i=0;i<tb.getTasks().size();i++) {
                            Button b = new Button(c);
                            b.setText(values[i].toString());
                            b.setAllCaps(false);
                            b.setLayoutParams(new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.MATCH_PARENT));
                            int finalI = i;
                            b.setOnClickListener(view -> ThingHomeSdk.newDeviceInstance(device.devId).publishDps("{\""+tb.getDpId()+"\": \""+keys[finalI]+"\"}", new IResultCallback() {
                                @Override
                                public void onError(String code, String error) {
                                    new MessageDialog(error,"Error",c);
                                    Log.d("sendOrder","error "+error);
                                }

                                @Override
                                public void onSuccess() {
                                    Log.d("sendOrder","done");
                                }
                            }));
                            if (device.getDps().get(String.valueOf(tb.getDpId())) != null) {
                                if (Objects.requireNonNull(device.getDps().get(String.valueOf(tb.getDpId()))).toString().equals(keys[i]) || Objects.requireNonNull(device.getDps().get(String.valueOf(tb.getDpId()))).toString().equals(values[i])) {
                                    b.setBackgroundResource(R.drawable.button_blue);
                                }
                            }
                            buttonsLayout.addView(b);
                            buttons.add(b);
                        }
                        sectionLayout.addView(buttonsLayout);
                        if (device.getCategoryCode().equals("zig_pir")) {
                            LinearLayout layout1 = new LinearLayout(c);
                            sectionLayout.setPadding(20,20,20,20);
                            TextView t1 = new TextView(c);
                            t1.setText("Keep Time");
                            content.addView(t1);
                            if (device.getDps().get("10") != null) {
                                Button b = new Button(c);
                                b.setText("30s");
                                b.setAllCaps(false);
                                b.setLayoutParams(new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.MATCH_PARENT));
                                b.setOnClickListener(view -> ThingHomeSdk.newDeviceInstance(device.devId).publishDps("{\"10\": \"30s\"}", new IResultCallback() {
                                    @Override
                                    public void onError(String code, String error) {
                                        new MessageDialog(error,"Error",c);
                                    }

                                    @Override
                                    public void onSuccess() {
                                    }
                                }));
                                if (device.getDps().get("10") != null) {
                                    if (device.getDps().get("10").toString().equals("30s")) {
                                        b.setBackgroundResource(R.drawable.button_blue);
                                    }
                                }
                                layout1.addView(b);
                                buttons.add(b);

                                Button b1 = new Button(c);
                                b1.setText("60s");
                                b1.setAllCaps(false);
                                b1.setLayoutParams(new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.MATCH_PARENT));
                                b1.setOnClickListener(view -> ThingHomeSdk.newDeviceInstance(device.devId).publishDps("{\"10\": \"60s\"}", new IResultCallback() {
                                    @Override
                                    public void onError(String code, String error) {
                                        new MessageDialog(error,"Error",c);
                                    }

                                    @Override
                                    public void onSuccess() {
                                    }
                                }));
                                if (device.getDps().get("10") != null) {
                                    if (device.getDps().get("10").toString().equals("60s")) {
                                        b1.setBackgroundResource(R.drawable.button_blue);
                                    }
                                }
                                layout1.addView(b1);
                                buttons.add(b1);

                                Button b2 = new Button(c);
                                b2.setText("120s");
                                b2.setAllCaps(false);
                                b2.setLayoutParams(new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.MATCH_PARENT));
                                b2.setOnClickListener(view -> ThingHomeSdk.newDeviceInstance(device.devId).publishDps("{\"10\": \"120s\"}", new IResultCallback() {
                                    @Override
                                    public void onError(String code, String error) {
                                        new MessageDialog(error,"Error",c);
                                    }

                                    @Override
                                    public void onSuccess() {
                                    }
                                }));
                                if (device.getDps().get("10") != null) {
                                    if (device.getDps().get("10").toString().equals("120s")) {
                                        b2.setBackgroundResource(R.drawable.button_blue);
                                    }
                                }
                                layout1.addView(b2);
                                buttons.add(b2);
                            }
                            content.addView(layout1);
                        }
                        content.addView(sectionLayout);
                        h.setEnumButtons(buttons);
                    }
                    else if (tb.getType().equals("value")) {
                        int max = tb.getValueSchemaBean().max;
                        int min = tb.getValueSchemaBean().min;
                        int step = tb.getValueSchemaBean().step;
                        String unit = tb.getValueSchemaBean().unit;
                        TextView t = new TextView(c);
                        t.setTextColor(c.getResources().getColor(R.color.black,null));
                        t.setText(tb.getName());
                        sectionLayout.addView(t);
                        TextView inf = new TextView(c);
                        inf.setText(MessageFormat.format("Max: {0}{1}  Min: {2}{3}  Step: {4}", max, unit, min, unit, step));
                        inf.setTextColor(c.getResources().getColor(R.color.black,null));
                        sectionLayout.addView(inf);
                        String currentValue = Objects.requireNonNull(device.getDps().get(String.valueOf(tb.getDpId()))).toString();
                        TextView tt = new TextView(c);
                        tt.setTextColor(c.getResources().getColor(R.color.black,null));
                        sectionLayout.addView(tt);
                        h.setValue(currentValue,tt);
                        EditText newVal = new EditText(c);
                        newVal.setTextSize(15);
                        newVal.setTextColor(c.getResources().getColor(R.color.black,null));
                        //newVal.setBackgroundResource(R.drawable.common_google_signin_btn_text_light_normal_background);
                        sectionLayout.addView(newVal);
                        newVal.setInputType(InputType.TYPE_CLASS_NUMBER);
                        Button b = new Button(c);
                        sectionLayout.addView(b);
                        b.setText("Send Value");
                        b.setAllCaps(false);
                        b.setTextSize(10);
                        b.setOnClickListener((view) ->{
                            if (newVal.getText() == null) {
                                Toast.makeText(c,"enter value",Toast.LENGTH_SHORT).show();
                                return ;
                            }
                            if (newVal.getText().toString().isEmpty()) {
                                Toast.makeText(c,"enter value",Toast.LENGTH_SHORT).show();
                                return ;
                            }
                            int val = Integer.parseInt(newVal.getText().toString());
                            if (val > max || val < min) {
                                Toast.makeText(c,"enter value between min and max "+val+" "+max+" "+min,Toast.LENGTH_SHORT).show();
                                return ;
                            }
                            ThingHomeSdk.newDeviceInstance(device.devId).publishDps("{\""+tb.getDpId()+"\": "+newVal.getText().toString()+"}", new IResultCallback() {
                                @Override
                                public void onError(String code, String error) {
                                    new MessageDialog(error+" "+code,"Error",c);
                                    Log.d("sendOrder","error "+error);
                                }

                                @Override
                                public void onSuccess() {
                                    Log.d("sendOrder","done");
                                }
                            });
                        });
                        content.addView(sectionLayout);
                    }
                    else if (tb.getType().equals("bool")) {
                        List<Button> buttons = new ArrayList<>();
                        Object[] values = tb.getTasks().values().toArray();
                        Object[] keys = tb.getTasks().keySet().toArray();
                        TextView t = new TextView(c);
                        t.setText(tb.getName());
                        t.setTextColor(c.getResources().getColor(R.color.black,null));
                        sectionLayout.addView(t);
                        LinearLayout buttonsLayout = new LinearLayout(c);
                        buttonsLayout.setPadding(5,5,5,5);
                        for (int i=0;i<tb.getTasks().size();i++) {
                            int finalI = i;
                            Button b = new Button(c);
                            b.setText(values[i].toString());
                            b.setAllCaps(false);
                            b.setLayoutParams(new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.MATCH_PARENT));
                            if (device.getDps().get(String.valueOf(tb.getDpId())) != null) {
                                boolean v = Boolean.parseBoolean(Objects.requireNonNull(device.getDps().get(String.valueOf(tb.getDpId()))).toString());
                                if (v) {
                                    if (keys[finalI].toString().equals("true")) {
                                        b.setBackgroundResource(R.drawable.button_blue);
                                    }
                                }
                                else {
                                    if (keys[finalI].toString().equals("false")) {
                                        b.setBackgroundResource(R.drawable.button_blue);
                                    }
                                }
                            }
                            b.setOnClickListener(view -> ThingHomeSdk.newDeviceInstance(device.devId).publishDps("{\""+tb.getDpId()+"\": "+keys[finalI]+"}", new IResultCallback() {
                                @Override
                                public void onError(String code, String error) {
                                    new MessageDialog(error,"Error",c);
                                    Log.d("sendOrder","error "+error);
                                }

                                @Override
                                public void onSuccess() {
                                    Log.d("sendOrder","done");
                                }
                            }));
                            if (device.getDps().get(String.valueOf(tb.getDpId())) != null) {
                                if (Objects.requireNonNull(device.getDps().get(String.valueOf(tb.getDpId()))).toString().equals(keys[i]) || Objects.requireNonNull(device.getDps().get(String.valueOf(tb.getDpId()))).toString().equals(values[i])) {
                                    b.setBackgroundResource(R.drawable.button_blue);
                                }
                            }
                            buttonsLayout.addView(b);
                            buttons.add(b);
                        }
                        sectionLayout.addView(buttonsLayout);
                        content.addView(sectionLayout);
                        h.setBool(buttons.get(0),buttons.get(1));
                    }
                }
            }

            @Override
            public void onError(String errorCode, String errorMessage) {

            }
        });
    }

    void setListener() {
        listener = new IDeviceListener() {
            @Override
            public void onDpUpdate(String devId, Map<String, Object> dpStr) {
                Log.d("boolProb",dpStr.toString());
                for (ControlDialogHelper h:helpers) {
                    Log.d("boolProb",h.tb.getSchemaBean().code+" ");
                    if (dpStr.get(h.tb.getSchemaBean().code) != null) {
                        Log.d("boolProb",h.tb.getSchemaBean().code+" not null");
                        Object x = dpStr.get(String.valueOf(h.tb.getSchemaBean().code));
                        if (x != null) {
                            Log.d("boolProb",h.tb.getSchemaBean().code+" not null 2");
                            if (h.tb.getType().equals("bool")) {
                                Log.d("boolProb",h.tb.getSchemaBean().code+" bool");
                                h.setBoolActive(Boolean.parseBoolean(x.toString()));
                            }
                            else if (h.tb.getType().equals("value")) {
                                Log.d("boolProb",h.tb.getSchemaBean().code+" val");
                                h.setValueText(x.toString());
                            }
                            else if (h.tb.getType().equals("enum")) {
                                Log.d("boolProb",h.tb.getSchemaBean().code+" enum");
                                h.setEnumActive(x.toString());
                            }
                        }
                    }
                }
            }

            @Override
            public void onRemoved(String devId) {

            }

            @Override
            public void onStatusChanged(String devId, boolean onlineV) {
                if (onlineV) {
                    online.setImageResource(android.R.drawable.presence_online);
                }
                else {
                    online.setImageResource(android.R.drawable.ic_notification_overlay);
                }
            }

            @Override
            public void onNetworkStatusChanged(String devId, boolean status) {

            }

            @Override
            public void onDevInfoUpdate(String devId) {

            }
        };
        ThingHomeSdk.newDeviceInstance(device.devId).registerDeviceListener(listener);
    }
}
