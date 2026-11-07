package com.ratco.checkin.Dialogs;

import android.app.Dialog;
import android.content.Context;
import android.os.Build;
import android.widget.Button;
import android.widget.SeekBar;
import android.widget.TextView;
import com.thingclips.smart.sdk.bean.DeviceBean;
import com.ratco.checkin.Classes.IRManager;
import com.ratco.checkin.Interfaces.SendOrderCallback;
import com.ratco.checkin.R;

public class IRACControlDialog {
    Dialog d;
    Context context;
    IRManager irManager;
    DeviceBean device;
    Button powerOn,powerOff,modeCooling,modeHeating,modeAutomatic,modeAirSupply,modeDehumidification,fanAuto,fanLow,fanMiddle,fanHigh,send;
    TextView temp;
    SeekBar seekBar;

    String power = IRManager.POWER_ON;
    String mode = IRManager.COOLING_MODE;
    String fan = IRManager.FAN_LOW;
    String tempValue = "24";
    int activeButtonResource = R.drawable.button_blue;
    int inactiveButtonResource = R.drawable.button_trans;

    public IRACControlDialog(Context context, DeviceBean device) {
        this.device = device;
        this.context = context;
        irManager = new IRManager();
        d = new Dialog(context);
        d.setContentView(R.layout.ir_ac_control_dialog);
        setDialog();
        d.create();
        d.show();
    }

    void setDialog() {
        powerOn = d.findViewById(R.id.button59);
        powerOff = d.findViewById(R.id.button60);
        modeCooling = d.findViewById(R.id.mode_cooling);
        modeHeating = d.findViewById(R.id.mood_heating);
        modeAutomatic = d.findViewById(R.id.moode_automatic);
        modeAirSupply = d.findViewById(R.id.moode_airsupply);
        modeDehumidification = d.findViewById(R.id.moode_dehumidification);
        fanAuto = d.findViewById(R.id.fan_auto);
        fanLow = d.findViewById(R.id.fan_low);
        fanMiddle = d.findViewById(R.id.fan_middle);
        fanHigh = d.findViewById(R.id.fan_high);
        seekBar = d.findViewById(R.id.seekBar3);
        temp = d.findViewById(R.id.textView91);
        send = d.findViewById(R.id.button61);
        setButtons();
        SendOrderCallback callback = new SendOrderCallback() {
            @Override
            public void onSuccess(String result) {
                new MessageDialog(result,"sent",context);
            }

            @Override
            public void onFailed(String error) {
                new MessageDialog(error,"error",context);
            }
        };

        powerOn.setOnClickListener(v->{
            power = IRManager.POWER_ON;
            setPowerButtons();
        });
        powerOff.setOnClickListener(v->{
            power = IRManager.POWER_OFF;
            setPowerButtons();
        });
        modeCooling.setOnClickListener(v->{
            mode = IRManager.COOLING_MODE;
            setModeButtons();
        });
        modeHeating.setOnClickListener(v->{
            mode = IRManager.HEATING_MODE;
            setModeButtons();
        });
        modeAutomatic.setOnClickListener(v->{
            mode = IRManager.AUTO_MODE;
            setModeButtons();
        });
        modeAirSupply.setOnClickListener(v->{
            mode = IRManager.AIR_SUPPLY_MODE;
            setModeButtons();
        });
        modeDehumidification.setOnClickListener(v->{
            mode = IRManager.DEHUMIDIFICATION_MODE;
            setModeButtons();
        });
        fanAuto.setOnClickListener(v->{
            fan = IRManager.FAN_AUTO;
            setFanButtons();
        });
        fanLow.setOnClickListener(v->{
            fan = IRManager.FAN_LOW;
            setFanButtons();
        });
        fanMiddle.setOnClickListener(v->{
            fan = IRManager.FAN_MIDDLE;
            setFanButtons();
        });
        fanHigh.setOnClickListener(v->{
            fan = IRManager.FAN_HIGH;
            setFanButtons();
        });
        seekBar.setMax(30);
        seekBar.setProgress(24);
        temp.setText("24");
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
            seekBar.setMin(16);
        }
        seekBar.setOnSeekBarChangeListener(new SeekBar.OnSeekBarChangeListener() {
            @Override
            public void onProgressChanged(SeekBar seekBar, int i, boolean b) {
                if (i >16 && i < 30) {
                    temp.setText(String.valueOf(i));
                    tempValue = String.valueOf(i);
                }
            }

            @Override
            public void onStartTrackingTouch(SeekBar seekBar) {

            }

            @Override
            public void onStopTrackingTouch(SeekBar seekBar) {

            }
        });
        send.setOnClickListener(v->{
            irManager.sendMultipleKeys(device,context,power,tempValue,mode,fan,callback);
        });
    }

    void setPowerButtons() {
        if (power.equals(IRManager.POWER_ON)) {
            powerOn.setBackgroundResource(activeButtonResource);
            powerOff.setBackgroundResource(inactiveButtonResource);
        }
        else if (power.equals(IRManager.POWER_OFF)) {
            powerOn.setBackgroundResource(inactiveButtonResource);
            powerOff.setBackgroundResource(R.drawable.button_blue);
        }
    }
    void setModeButtons() {
        if (mode.equals(IRManager.COOLING_MODE)) {
            modeCooling.setBackgroundResource(activeButtonResource);
            modeHeating.setBackgroundResource(inactiveButtonResource);
            modeAutomatic.setBackgroundResource(inactiveButtonResource);
            modeAirSupply.setBackgroundResource(inactiveButtonResource);
            modeDehumidification.setBackgroundResource(inactiveButtonResource);
        }
        else if (mode.equals(IRManager.HEATING_MODE)) {
            modeCooling.setBackgroundResource(inactiveButtonResource);
            modeHeating.setBackgroundResource(activeButtonResource);
            modeAutomatic.setBackgroundResource(inactiveButtonResource);
            modeAirSupply.setBackgroundResource(inactiveButtonResource);
            modeDehumidification.setBackgroundResource(inactiveButtonResource);
        }
        else if (mode.equals(IRManager.AUTO_MODE)) {
            modeCooling.setBackgroundResource(inactiveButtonResource);
            modeHeating.setBackgroundResource(inactiveButtonResource);
            modeAutomatic.setBackgroundResource(activeButtonResource);
            modeAirSupply.setBackgroundResource(inactiveButtonResource);
            modeDehumidification.setBackgroundResource(inactiveButtonResource);
        }
        else if (mode.equals(IRManager.AIR_SUPPLY_MODE)) {
            modeCooling.setBackgroundResource(inactiveButtonResource);
            modeHeating.setBackgroundResource(inactiveButtonResource);
            modeAutomatic.setBackgroundResource(inactiveButtonResource);
            modeAirSupply.setBackgroundResource(activeButtonResource);
            modeDehumidification.setBackgroundResource(inactiveButtonResource);
        }
        else if (mode.equals(IRManager.DEHUMIDIFICATION_MODE)) {
            modeCooling.setBackgroundResource(inactiveButtonResource);
            modeHeating.setBackgroundResource(inactiveButtonResource);
            modeAutomatic.setBackgroundResource(inactiveButtonResource);
            modeAirSupply.setBackgroundResource(inactiveButtonResource);
            modeDehumidification.setBackgroundResource(activeButtonResource);
        }
    }
    void setFanButtons() {
        if (fan.equals(IRManager.FAN_AUTO)) {
            fanAuto.setBackgroundResource(activeButtonResource);
            fanLow.setBackgroundResource(inactiveButtonResource);
            fanMiddle.setBackgroundResource(inactiveButtonResource);
            fanHigh.setBackgroundResource(inactiveButtonResource);
        }
        else if (fan.equals(IRManager.FAN_LOW)) {
            fanAuto.setBackgroundResource(inactiveButtonResource);
            fanLow.setBackgroundResource(activeButtonResource);
            fanMiddle.setBackgroundResource(inactiveButtonResource);
            fanHigh.setBackgroundResource(inactiveButtonResource);
        }
        else if (fan.equals(IRManager.FAN_MIDDLE)) {
            fanAuto.setBackgroundResource(inactiveButtonResource);
            fanLow.setBackgroundResource(inactiveButtonResource);
            fanMiddle.setBackgroundResource(activeButtonResource);
            fanHigh.setBackgroundResource(inactiveButtonResource);
        }
        else if (fan.equals(IRManager.FAN_HIGH)) {
            fanAuto.setBackgroundResource(inactiveButtonResource);
            fanLow.setBackgroundResource(inactiveButtonResource);
            fanMiddle.setBackgroundResource(inactiveButtonResource);
            fanHigh.setBackgroundResource(activeButtonResource);
        }
    }
    void setButtons() {
        setPowerButtons();
        setModeButtons();
        setFanButtons();
    }
}
