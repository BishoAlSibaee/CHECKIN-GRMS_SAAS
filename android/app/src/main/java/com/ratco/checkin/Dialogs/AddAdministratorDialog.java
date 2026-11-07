package com.ratco.checkin.Dialogs;

import android.app.Dialog;
import android.content.Context;
import android.view.View;
import android.widget.Button;
import android.widget.EditText;

import com.ratco.checkin.App;
import com.ratco.checkin.Classes.CheckInHome;
import com.ratco.checkin.R;
import com.thingclips.smart.home.sdk.ThingHomeSdk;
import com.thingclips.smart.home.sdk.anntation.MemberRole;
import com.thingclips.smart.home.sdk.bean.MemberBean;
import com.thingclips.smart.home.sdk.bean.MemberWrapperBean;
import com.thingclips.smart.sdk.api.IThingDataCallback;

import java.util.Timer;
import java.util.TimerTask;

public class AddAdministratorDialog {
    Dialog d ;
    EditText newAccountText;
    Button cancel,add;


    public AddAdministratorDialog(Context c) {
        d = new Dialog(c);
        d.setContentView(R.layout.add_administrator);
        newAccountText = d.findViewById(R.id.editTextText);
        cancel = d.findViewById(R.id.button54);
        add = d.findViewById(R.id.button55);
        cancel.setOnClickListener(v -> {
            d.dismiss();
        });
        add.setOnClickListener(new View.OnClickListener() {
            @Override
            public void onClick(View view) {
                if (newAccountText.getText().toString().isEmpty()) {
                    new MessageDialog("enter new account","error",c);
                }
                else {
                    String account =  newAccountText.getText().toString();
                    for (int i=0; i<App.ProjectHomes.size(); i++) {
                        CheckInHome h = App.ProjectHomes.get(i);
                        MemberWrapperBean.Builder b = new MemberWrapperBean.Builder();
                        b.setHomeId(h.Home.getHomeId())
                                .setAutoAccept(true)
                                .setCountryCode("966")
                                .setAdmin(true)
                                .setNickName(account)
                                .setAccount(account)
                                .setRole(MemberRole.ROLE_ADMIN);
                        int finalI = i;
                        Timer t = new Timer();
                        t.schedule(new TimerTask() {
                            @Override
                            public void run() {
                                ThingHomeSdk.getMemberInstance().addMember(b.build(), new IThingDataCallback<MemberBean>() {
                                    @Override
                                    public void onSuccess(MemberBean result) {
                                        if (finalI == App.ProjectHomes.size()-1) {
                                            d.dismiss();
                                            new MessageDialog("done","done",c);
                                        }
                                    }

                                    @Override
                                    public void onError(String errorCode, String errorMessage) {
                                        new MessageDialog(errorMessage,errorCode,c);
                                    }
                                });
                            }
                        },2000L * (i+1));

                    }

                }
            }
        });
        d.create();
        d.show();
    }
}
