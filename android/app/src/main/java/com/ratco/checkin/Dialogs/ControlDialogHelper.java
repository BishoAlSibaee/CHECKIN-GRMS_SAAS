package com.ratco.checkin.Dialogs;

import android.widget.Button;
import android.widget.TextView;

import com.thingclips.smart.home.sdk.bean.scene.dev.TaskListBean;
import com.ratco.checkin.R;
import java.util.List;

public class ControlDialogHelper {

    public TaskListBean tb;
    List<Button> enumButtons;
    String currentValue;
    TextView currentValueTv;
    Button boolTrue;
    Button boolFalse;

    public ControlDialogHelper(TaskListBean tb) {
        this.tb = tb;
    }

    public void setEnumButtons(List<Button> enumButtons) {
        this.enumButtons = enumButtons;
    }

    public void setValue(String value,TextView tv) {
        this.currentValue = value;
        this.currentValueTv = tv;
        this.currentValueTv.setText(this.currentValue);
    }

    public void setValueText(String value) {
        this.currentValueTv.setText(value);
    }

    public void setBool(Button tr,Button fa) {
        this.boolFalse = fa;
        this.boolTrue = tr;
    }

    public void setEnumActive(String enumText) {
        for (int i=0;i<enumButtons.size();i++) {
            if (enumButtons.get(i).getText().toString().equalsIgnoreCase(enumText)) {
                enumButtons.get(i).setBackgroundResource(R.drawable.button_blue);
            }
            else {
                enumButtons.get(i).setBackgroundResource(R.drawable.button_trans);
            }
        }
    }

    public void setBoolActive(boolean active) {
        if (active) {
            this.boolTrue.setBackgroundResource(R.drawable.button_blue);
            this.boolFalse.setBackgroundResource(R.drawable.button_trans);
        }
        else {
            this.boolFalse.setBackgroundResource(R.drawable.button_blue);
            this.boolTrue.setBackgroundResource(R.drawable.button_trans);
        }
    }

}
